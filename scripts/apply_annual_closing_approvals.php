<?php
require_once __DIR__ . '/../config/database.php';

$sql = <<<'SQL'
CREATE TABLE IF NOT EXISTS annual_closing_approvals (
    id BIGSERIAL PRIMARY KEY,
    batch_id INTEGER NOT NULL REFERENCES annual_closing_batches(id) ON DELETE CASCADE,
    approver_type VARCHAR(20) NOT NULL DEFAULT 'super_admin',
    approved_by INTEGER,
    super_admin_id INTEGER,
    approved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    approval_notes TEXT,
    signature_hash VARCHAR(64),
    ip_address VARCHAR(45),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT unique_batch_approval UNIQUE (batch_id, approver_type)
);

CREATE INDEX IF NOT EXISTS idx_annual_closing_approvals_batch ON annual_closing_approvals (batch_id);
CREATE INDEX IF NOT EXISTS idx_annual_closing_approvals_super_admin ON annual_closing_approvals (super_admin_id);
SQL;

try {
    $pdo->exec($sql);
    $stmt = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_name = 'annual_closing_approvals'");
    if ($stmt->fetch()) {
        echo "Table annual_closing_approvals created successfully.\n";
    } else {
        echo "Table may already exist or creation status unclear.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}