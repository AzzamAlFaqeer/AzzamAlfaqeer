<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function migrations_table_exists(PDO $pdo): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = current_schema() AND table_name = 'migrations'
    ");
    $stmt->execute();
    return (int) $stmt->fetchColumn() > 0;
}

function ensure_migrations_table(PDO $pdo): void
{
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS migrations (
    id BIGSERIAL PRIMARY KEY,
    migration_name VARCHAR(255) NOT NULL,
    executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    batch_number INTEGER NOT NULL,
    checksum VARCHAR(64) NOT NULL
);
SQL);
}

function applied_migration_names(PDO $pdo): array
{
    if (!migrations_table_exists($pdo)) {
        return [];
    }

    $stmt = $pdo->query('SELECT migration_name FROM migrations ORDER BY id ASC');
    return array_map(static fn(array $row): string => (string) $row['migration_name'], $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
}

function run_migrations(PDO $pdo, bool $dryRun = false): int
{
    $migrationsDir = __DIR__ . '/../migrations';
    $files = glob($migrationsDir . '/*.sql') ?: [];
    sort($files);

    ensure_migrations_table($pdo);
    $applied = applied_migration_names($pdo);
    $batchNumber = (int) $pdo->query('SELECT COALESCE(MAX(batch_number), 0) + 1 FROM migrations')->fetchColumn();
    $appliedCount = 0;
    $pendingCount = 0;

    foreach ($files as $file) {
        $migrationName = basename($file);
        if (in_array($migrationName, $applied, true)) {
            continue;
        }

        $pendingCount++;
        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new RuntimeException('Unable to read migration: ' . $migrationName);
        }

        $checksum = hash('sha256', $sql);

        if ($dryRun) {
            echo "[DRY-RUN] {$migrationName}\n";
            continue;
        }

        echo "[APPLY] {$migrationName}\n";
        $pdo->beginTransaction();
        try {
            $pdo->exec($sql);
            $stmt = $pdo->prepare('INSERT INTO migrations (migration_name, executed_at, batch_number, checksum) VALUES (?, CURRENT_TIMESTAMP, ?, ?)');
            $stmt->execute([$migrationName, $batchNumber, $checksum]);
            $pdo->commit();
            $appliedCount++;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    return $dryRun ? $pendingCount : $appliedCount;
}

$dryRun = in_array('--dry-run', $argv, true);

try {
    $count = run_migrations($pdo, $dryRun);
    if ($dryRun) {
        echo "Dry run completed. Pending migrations: {$count}\n";
    } else {
        echo "Applied migrations: {$count}\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
