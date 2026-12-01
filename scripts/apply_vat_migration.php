<?php
require_once __DIR__ . '/../config/database.php';

echo "=== ترحيل ضريبة القيمة المضافة ===\n";

// Saudi VAT support: tenant rate setting, stored VAT on invoices/purchases,
// and the two VAT ledger accounts. Safe to run more than once.

try {
    $pdo->exec("ALTER TABLE institution_settings ADD COLUMN vat_rate NUMERIC(5,2) NOT NULL DEFAULT 15.00");
    echo "[OK] institution_settings.vat_rate\n";
} catch (Exception $e) {
    echo "[~] institution_settings.vat_rate: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec("ALTER TABLE invoices ADD COLUMN vat_rate NUMERIC(5,2) NOT NULL DEFAULT 0.00");
    echo "[OK] invoices.vat_rate\n";
} catch (Exception $e) {
    echo "[~] invoices.vat_rate: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec("ALTER TABLE invoices ADD COLUMN vat_amount NUMERIC(12,2) NOT NULL DEFAULT 0.00");
    echo "[OK] invoices.vat_amount\n";
} catch (Exception $e) {
    echo "[~] invoices.vat_amount: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec("ALTER TABLE purchases ADD COLUMN vat_rate NUMERIC(5,2) NOT NULL DEFAULT 0.00");
    echo "[OK] purchases.vat_rate\n";
} catch (Exception $e) {
    echo "[~] purchases.vat_rate: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec("ALTER TABLE purchases ADD COLUMN vat_amount NUMERIC(12,2) NOT NULL DEFAULT 0.00");
    echo "[OK] purchases.vat_amount\n";
} catch (Exception $e) {
    echo "[~] purchases.vat_amount: " . $e->getMessage() . "\n";
}

// VAT accounts per tenant: 1400 input VAT (asset), 2300 output VAT (liability).
$hasTenant = false;
try {
    $hasTenant = (bool) $pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_name = 'accounts' AND column_name = 'tenant_id'")->fetchColumn();
} catch (Exception $e) {
    echo "[~] accounts tenant check: " . $e->getMessage() . "\n";
}

$vatAccounts = [
    ['1400', 'ضريبة القيمة المضافة القابلة للاسترداد', 'asset'],
    ['2300', 'ضريبة القيمة المضافة المستحقة', 'liability'],
];

try {
    $tenantIds = $hasTenant
        ? $pdo->query("SELECT id FROM tenants")->fetchAll(PDO::FETCH_COLUMN)
        : [null];

    foreach ($tenantIds as $tid) {
        foreach ($vatAccounts as [$code, $name, $type]) {
            if ($hasTenant) {
                $exists = $pdo->prepare("SELECT COUNT(*) FROM accounts WHERE tenant_id = ? AND account_code = ?");
                $exists->execute([$tid, $code]);
                if ((int) $exists->fetchColumn() === 0) {
                    $ins = $pdo->prepare("INSERT INTO accounts (tenant_id, account_code, account_name, account_type, is_system) VALUES (?, ?, ?, ?, 1)");
                    $ins->execute([$tid, $code, $name, $type]);
                    echo "[OK] account $code for tenant $tid\n";
                }
            } else {
                $exists = $pdo->prepare("SELECT COUNT(*) FROM accounts WHERE account_code = ?");
                $exists->execute([$code]);
                if ((int) $exists->fetchColumn() === 0) {
                    $ins = $pdo->prepare("INSERT INTO accounts (account_code, account_name, account_type, is_system) VALUES (?, ?, ?, 1)");
                    $ins->execute([$code, $name, $type]);
                    echo "[OK] account $code\n";
                }
            }
        }
    }
} catch (Exception $e) {
    echo "[~] accounts: " . $e->getMessage() . "\n";
}

echo "\n[تم بنجاح]\n";
