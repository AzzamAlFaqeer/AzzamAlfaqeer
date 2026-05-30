<?php
/**
 * Seed script: Creates the super_admins table and default super admin user
 *
 * Usage: php scripts/seed_super_admin.php
 *
 * Safe to run multiple times.
 */

// Detect base path
$basePath = dirname(__DIR__);
require_once $basePath . '/config/database.php';

echo "=== Super Admin Seed Script ===\n\n";

$seedPassword = trim((string) ($argv[1] ?? getenv('SUPER_ADMIN_SEED_PASSWORD') ?: ''));
$generatedPassword = false;
if ($seedPassword === '') {
    $seedPassword = bin2hex(random_bytes(8));
    $generatedPassword = true;
}

try {
    // 1. Create super_admins table if not exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS super_admins (
            id BIGSERIAL PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            email VARCHAR(100),
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(100) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'super_admin',
            is_active SMALLINT NOT NULL DEFAULT 1,
            last_login_at TIMESTAMP,
            last_login_ip VARCHAR(45),
            password_changed_at TIMESTAMP,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "[OK] super_admins table ensured.\n";

    // 2. Create default super admin user with a supplied or generated password
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM super_admins WHERE username = ?");
    $stmt->execute(['superadmin']);
    $count = (int) $stmt->fetchColumn();

    if ($count === 0) {
        $hash = password_hash($seedPassword, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("
            INSERT INTO super_admins (username, email, password_hash, full_name, role)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute(['superadmin', 'superadmin@car-detailing.com', $hash, 'مدير النظام العام', 'super_admin']);
        echo "[OK] Default super admin created: username=superadmin, password={$seedPassword}\n";
        if ($generatedPassword) {
            echo "[INFO] Password was generated automatically for this run. Store it securely.\n";
        }
    } else {
        echo "[OK] Super admin user already exists. Skipping.\n";
    }

    // 3. Create platform_tenants table if not exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS platform_tenants (
            id BIGSERIAL PRIMARY KEY,
            name VARCHAR(200) NOT NULL,
            slug VARCHAR(100) NOT NULL UNIQUE,
            email VARCHAR(100),
            phone VARCHAR(30),
            address TEXT,
            logo_url VARCHAR(255),
            package VARCHAR(50) NOT NULL DEFAULT 'basic',
            subscription_start DATE,
            subscription_end DATE,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            max_users INTEGER NOT NULL DEFAULT 5,
            max_storage_mb INTEGER NOT NULL DEFAULT 1024,
            allow_api_access SMALLINT NOT NULL DEFAULT 0,
            created_by_super_admin INTEGER,
            domain VARCHAR(255),
            schema_name VARCHAR(100),
            notes TEXT,
            api_key VARCHAR(255),
            last_active_at TIMESTAMP,
            data_size_bytes BIGINT NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "[OK] platform_tenants table ensured.\n";

    // 4. Create platform_notifications table if not exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS platform_notifications (
            id BIGSERIAL PRIMARY KEY,
            tenant_id INTEGER,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            notification_type VARCHAR(50) NOT NULL DEFAULT 'info',
            action_url VARCHAR(255),
            expires_at TIMESTAMP,
            is_read SMALLINT NOT NULL DEFAULT 0,
            created_by INTEGER,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "[OK] platform_notifications table ensured.\n";

    // 5. Create platform_logs table if not exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS platform_logs (
            id BIGSERIAL PRIMARY KEY,
            super_admin_id INTEGER,
            action VARCHAR(100) NOT NULL,
            target_type VARCHAR(50),
            target_id BIGINT,
            target_name VARCHAR(200),
            description TEXT,
            ip_address VARCHAR(45),
            user_agent TEXT,
            old_values JSONB,
            new_values JSONB,
            severity VARCHAR(20) NOT NULL DEFAULT 'info',
            module VARCHAR(100),
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "[OK] platform_logs table ensured.\n";

    echo "\n=== Seed completed successfully ===\n";
} catch (Throwable $e) {
    echo "[ERROR] " . $e->getMessage() . "\n";
    exit(1);
}
