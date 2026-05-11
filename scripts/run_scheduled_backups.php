<?php
/**
 * Scheduled Backup Runner
 *
 * يُنفذ عبر Cron Job كل 15 دقيقة:
 * /15 * * * * php /path/to/scripts/run_scheduled_backups.php
 *
 * أو كل ساعة:
 * 0 * * * * php /path/to/scripts/run_scheduled_backups.php
 */

if (function_exists('sapi_windows_cp_set')) {
    @sapi_windows_cp_set(65001);
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/tenant.php';
require_once __DIR__ . '/../includes/backup_service.php';
require_once __DIR__ . '/../includes/legacy_backup_tools.php';

function run_scheduled_backup_for_tenant(PDO $pdo, int $tenantId): array
{
    $_SESSION['tenant_id'] = $tenantId;

    $settings = get_backup_settings($pdo);

    if ((int) $settings['backup_schedule_enabled'] !== 1) {
        return ['skipped' => true, 'reason' => 'schedule_disabled', 'tenant_id' => $tenantId];
    }

    $now = new DateTime('now', new DateTimeZone('UTC'));
    $currentTime = $now->format('H:i');
    $currentDayOfWeek = (int) $now->format('w');
    $currentDayOfMonth = (int) $now->format('j');

    $targetTime = $settings['backup_time'];
    $frequency = $settings['backup_frequency'];

    if ($currentTime !== $targetTime) {
        return ['skipped' => true, 'reason' => 'not_scheduled_time', 'tenant_id' => $tenantId, 'expected_time' => $targetTime, 'current_time' => $currentTime];
    }

    $shouldRun = false;
    switch ($frequency) {
        case 'daily':
            $shouldRun = true;
            break;
        case 'weekly':
            $shouldRun = ((int) $settings['backup_day_of_week'] === $currentDayOfWeek);
            break;
        case 'monthly':
            $shouldRun = ((int) $settings['backup_day_of_month'] === $currentDayOfMonth);
            break;
    }

    if (!$shouldRun) {
        return ['skipped' => true, 'reason' => 'not_scheduled_day', 'tenant_id' => $tenantId, 'frequency' => $frequency];
    }

    $lastBackup = $settings['last_backup_at'];
    if ($lastBackup) {
        $lastBackupDate = new DateTime($lastBackup, new DateTimeZone('UTC'));
        $hoursSinceLastBackup = ($now->getTimestamp() - $lastBackupDate->getTimestamp()) / 3600;
        if ($hoursSinceLastBackup < 23) {
            return ['skipped' => true, 'reason' => 'backup_already_today', 'tenant_id' => $tenantId, 'hours_ago' => round($hoursSinceLastBackup, 1)];
        }
    }

    try {
        $result = create_system_backup($pdo, [
            'type' => 'auto',
            'created_by' => 0,
            'include_uploads' => !empty($settings['backup_include_uploads']),
            'notes' => 'نسخة احتياطية مجدولة تلقائية',
        ]);

        apply_retention_policy($pdo, $tenantId, (int) $settings['backup_retention_count']);

        write_backup_status($pdo, 'ready', 'تم إنشاء نسخة احتياطية مجدولة بنجاح.');

        return ['success' => true, 'tenant_id' => $tenantId, 'result' => $result];
    } catch (Throwable $e) {
        write_backup_status($pdo, 'failed', $e->getMessage());
        return ['success' => false, 'tenant_id' => $tenantId, 'error' => $e->getMessage()];
    }
}

function apply_retention_policy(PDO $pdo, int $tenantId, int $retentionCount): void
{
    $backups = list_system_backups($pdo, 1000);

    $tenantBackups = array_filter($backups, function($b) use ($tenantId) {
        return (int) ($b['tenant_id'] ?? 0) === $tenantId;
    });

    usort($tenantBackups, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });

    $toDelete = array_slice($tenantBackups, $retentionCount);

    foreach ($toDelete as $backup) {
        try {
            delete_backup_record($pdo, (int) $backup['id']);
        } catch (Throwable $e) {
            // تجاهل أخطاء الحذف
        }
    }
}

if (php_sapi_name() === 'cli') {
    echo "Scheduled Backup Runner - " . date('Y-m-d H:i:s') . "\n";
    echo str_repeat('=', 50) . "\n";

    if (!function_exists('table_exists')) {
        function table_exists(PDO $pdo, string $tableName): bool
        {
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM information_schema.tables
                WHERE table_schema = current_schema() AND table_name = ?
            ");
            $stmt->execute([$tableName]);
            return (int) $stmt->fetchColumn() > 0;
        }
    }

    if (!table_exists($pdo, 'institution_settings')) {
        echo "ERROR: institution_settings table not found.\n";
        exit(1);
    }

    $stmt = $pdo->query("SELECT DISTINCT tenant_id FROM institution_settings WHERE backup_schedule_enabled = 1");
    $tenants = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($tenants)) {
        echo "No tenants with scheduled backups enabled.\n";
        exit(0);
    }

    echo "Found " . count($tenants) . " tenant(s) with scheduled backups.\n\n";

    $results = [];
    foreach ($tenants as $tenantId) {
        echo "Processing Tenant ID: $tenantId ... ";
        $result = run_scheduled_backup_for_tenant($pdo, (int) $tenantId);
        $results[$tenantId] = $result;

        if (!empty($result['skipped'])) {
            echo "SKIPPED ({$result['reason']})\n";
        } elseif (!empty($result['success'])) {
            echo "SUCCESS\n";
        } else {
            echo "FAILED ({$result['error']})\n";
        }
    }

    echo "\n" . str_repeat('=', 50) . "\n";
    echo "Summary:\n";
    $successCount = count(array_filter($results, fn($r) => !empty($r['success'])));
    $skippedCount = count(array_filter($results, fn($r) => !empty($r['skipped'])));
    $failedCount = count(array_filter($results, fn($r) => !empty($r['success']) && $r['success'] === false));
    echo "- Success: $successCount\n";
    echo "- Skipped: $skippedCount\n";
    echo "- Failed: $failedCount\n";
}
