<?php
require_once __DIR__ . '/../config/database.php';

echo "=== ترحيل الفترات المحاسبية ===\n";

try {
    $pdo->exec("DROP TABLE IF EXISTS accounting_periods");
    echo "[OK] تم حذف الجدول القديم\n";
} catch (Exception $e) {
    echo "[~] " . $e->getMessage() . "\n";
}

$pdo->exec("
    CREATE TABLE accounting_periods (
        id BIGSERIAL PRIMARY KEY,
        tenant_id INTEGER NOT NULL DEFAULT 1,
        fiscal_year INTEGER NOT NULL,
        period_type VARCHAR(20) NOT NULL DEFAULT 'monthly',
        period_value INTEGER NOT NULL DEFAULT 1,
        period_name VARCHAR(100) NOT NULL,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'open',
        closed_at TIMESTAMP,
        closed_by INTEGER,
        lock_reason TEXT,
        notes TEXT,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT unique_tenant_period UNIQUE (tenant_id, fiscal_year, period_type, period_value)
    )
");
echo "[OK] تم إنشاء الجدول الجديد\n";

$pdo->exec("CREATE INDEX idx_accounting_periods_tenant ON accounting_periods (tenant_id, fiscal_year)");
$pdo->exec("CREATE INDEX idx_accounting_periods_status ON accounting_periods (tenant_id, status)");
echo "[OK] تم إنشاء الفهارس\n";

try {
    $pdo->exec("ALTER TABLE institution_settings ADD COLUMN fiscal_year_start_month INTEGER NOT NULL DEFAULT 1");
    echo "[OK] fiscal_year_start_month\n";
} catch (Exception $e) {
    echo "[~] fiscal_year_start_month: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec("ALTER TABLE institution_settings ADD COLUMN period_type VARCHAR(20) NOT NULL DEFAULT 'monthly'");
    echo "[OK] period_type\n";
} catch (Exception $e) {
    echo "[~] period_type: " . $e->getMessage() . "\n";
}

echo "\n[تم بنجاح]\n";