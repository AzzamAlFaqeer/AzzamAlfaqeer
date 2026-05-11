-- Super Admin System Migration
-- Creates isolated tables for Super Admin management

SET search_path TO public;

-- =============================================
-- Table 1: super_admins
-- Separate authentication for Super Admins
-- =============================================
CREATE TABLE IF NOT EXISTS super_admins (
    id BIGSERIAL PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'super_admin',
    is_active SMALLINT NOT NULL DEFAULT 1,
    last_login_at TIMESTAMP,
    last_login_ip VARCHAR(45),
    password_changed_at TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_super_admins_username ON super_admins (username);
CREATE INDEX IF NOT EXISTS idx_super_admins_email ON super_admins (email);
CREATE INDEX IF NOT EXISTS idx_super_admins_is_active ON super_admins (is_active);

-- =============================================
-- Table 2: platform_tenants
-- Stores all tenant institutions (organizations)
-- =============================================
CREATE TABLE IF NOT EXISTS platform_tenants (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(80) NOT NULL UNIQUE,
    email VARCHAR(150),
    phone VARCHAR(30),
    address TEXT,
    package VARCHAR(50) NOT NULL DEFAULT 'basic',
    subscription_start DATE,
    subscription_end DATE,
    status VARCHAR(30) NOT NULL DEFAULT 'active',
    max_users INTEGER NOT NULL DEFAULT 5,
    max_storage_mb INTEGER NOT NULL DEFAULT 1024,
    allow_api_access SMALLINT NOT NULL DEFAULT 0,
    settings JSONB,
    created_by_super_admin INTEGER,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_platform_tenants_slug ON platform_tenants (slug);
CREATE INDEX IF NOT EXISTS idx_platform_tenants_status ON platform_tenants (status);
CREATE INDEX IF NOT EXISTS idx_platform_tenants_subscription_end ON platform_tenants (subscription_end);

-- =============================================
-- Table 3: platform_logs
-- Super Admin activity logs (isolated from tenant activity_log)
-- =============================================
CREATE TABLE IF NOT EXISTS platform_logs (
    id BIGSERIAL PRIMARY KEY,
    super_admin_id INTEGER NOT NULL,
    action VARCHAR(100) NOT NULL,
    target_type VARCHAR(50),
    target_id INTEGER,
    target_name VARCHAR(150),
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    old_values JSONB,
    new_values JSONB,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_platform_logs_super_admin ON platform_logs (super_admin_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_platform_logs_action ON platform_logs (action, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_platform_logs_target ON platform_logs (target_type, target_id);
CREATE INDEX IF NOT EXISTS idx_platform_logs_created_at ON platform_logs (created_at DESC);

-- =============================================
-- Table 4: platform_notifications
-- Notifications for expiring subscriptions
-- =============================================
CREATE TABLE IF NOT EXISTS platform_notifications (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT,
    is_read SMALLINT NOT NULL DEFAULT 0,
    sent_at TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_platform_notifications_tenant ON platform_notifications (tenant_id, is_read, created_at DESC);

-- =============================================
-- Insert default Super Admin
-- Username: superadmin
-- Password: SuperAdmin@2024 (change after first login)
-- =============================================
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM super_admins WHERE username = 'superadmin') THEN
        INSERT INTO super_admins (username, email, password_hash, full_name, role, is_active)
        VALUES (
            'superadmin',
            'admin@platform.com',
            '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
            'المشرف العام',
            'super_admin',
            1
        );
    END IF;
END $$;

-- =============================================
-- Create/update old users with super_admin role
-- Mark them as super_admin in users table
-- =============================================
-- This is for backward compatibility
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM users WHERE role = 'super_admin') THEN
        UPDATE users SET is_active = 0 WHERE role = 'super_admin' AND username != 'superadmin';
    END IF;
END $$;
