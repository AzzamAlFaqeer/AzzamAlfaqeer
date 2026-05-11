<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS remember_me_tokens (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    user_id BIGINT NOT NULL,
    selector VARCHAR(32) NOT NULL UNIQUE,
    token_hash VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_used_at TIMESTAMP NULL,
    user_agent TEXT NULL,
    ip_address VARCHAR(45) NULL
);
SQL);

echo "remember_me_tokens ensured\n";
