-- PostgreSQL conversion of pre_live_multitenant_20260407_024249.sql
-- Source: MariaDB dump converted for PostgreSQL compatibility
SET client_encoding = 'UTF8';
SET TIME ZONE 'UTC';

DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS employee_salary_advance_settlements;
DROP TABLE IF EXISTS employee_salary_penalty_settlements;
DROP TABLE IF EXISTS institution_settings;
DROP TABLE IF EXISTS system_backups;
DROP TABLE IF EXISTS tenants;
DROP TABLE IF EXISTS users;

CREATE TABLE tenants (
id BIGSERIAL NOT NULL,
name varchar(150) NOT NULL,
slug varchar(120) NOT NULL,
status VARCHAR(50) NOT NULL DEFAULT 'active',
created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
PRIMARY KEY (id),
CONSTRAINT uq_tenants_slug UNIQUE (slug)
);

CREATE TABLE customers (
id BIGSERIAL NOT NULL,
tenant_id BIGINT NOT NULL DEFAULT 1,
name varchar(120) NOT NULL,
phone varchar(20) NOT NULL,
alt_phone varchar(20) DEFAULT NULL,
customer_type VARCHAR(50) NOT NULL DEFAULT 'regular',
address text DEFAULT NULL,
notes text DEFAULT NULL,
total_credit decimal(12,2) NOT NULL DEFAULT 0.00,
is_active SMALLINT NOT NULL DEFAULT 1,
created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
PRIMARY KEY (id),
CONSTRAINT fk_customers_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
);

CREATE TABLE employee_salary_advance_settlements (
id BIGSERIAL NOT NULL,
tenant_id BIGINT NOT NULL DEFAULT 1,
salary_payment_id BIGINT NOT NULL,
advance_id BIGINT NOT NULL,
amount decimal(12,2) NOT NULL DEFAULT 0.00,
created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
PRIMARY KEY (id),
CONSTRAINT fk_emp_salary_adv_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
);

CREATE TABLE employee_salary_penalty_settlements (
id BIGSERIAL NOT NULL,
tenant_id BIGINT NOT NULL DEFAULT 1,
salary_payment_id BIGINT NOT NULL,
penalty_id BIGINT NOT NULL,
amount decimal(12,2) NOT NULL DEFAULT 0.00,
created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
PRIMARY KEY (id),
CONSTRAINT fk_emp_salary_pen_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
);

CREATE TABLE institution_settings (
id BIGSERIAL NOT NULL,
tenant_id BIGINT NOT NULL DEFAULT 1,
shop_name_ar varchar(150) NOT NULL DEFAULT '',
shop_name_en varchar(150) NOT NULL DEFAULT '',
address_ar text DEFAULT NULL,
address_en text DEFAULT NULL,
logo_path varchar(255) DEFAULT NULL,
backup_schedule_enabled SMALLINT NOT NULL DEFAULT 0,
backup_frequency VARCHAR(50) NOT NULL DEFAULT 'daily',
backup_time char(5) NOT NULL DEFAULT '02:00',
backup_day_of_week SMALLINT NOT NULL DEFAULT 6,
backup_day_of_month SMALLINT NOT NULL DEFAULT 1,
backup_include_uploads SMALLINT NOT NULL DEFAULT 1,
backup_retention_count BIGINT NOT NULL DEFAULT 10,
backup_alert_enabled SMALLINT NOT NULL DEFAULT 1,
backup_alert_hours BIGINT NOT NULL DEFAULT 30,
last_backup_at TIMESTAMP DEFAULT NULL,
last_backup_status varchar(30) DEFAULT NULL,
last_backup_message varchar(255) DEFAULT NULL,
updated_by BIGINT DEFAULT NULL,
updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
PRIMARY KEY (id),
CONSTRAINT uq_institution_settings_tenant UNIQUE (tenant_id),
CONSTRAINT fk_institution_settings_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
);

CREATE TABLE system_backups (
id BIGSERIAL NOT NULL,
tenant_id BIGINT NOT NULL DEFAULT 1,
backup_name varchar(255) NOT NULL,
backup_type VARCHAR(50) NOT NULL DEFAULT 'manual',
file_path varchar(255) NOT NULL,
file_size BIGINT NOT NULL DEFAULT 0,
checksum_sha1 char(40) DEFAULT NULL,
includes_uploads SMALLINT NOT NULL DEFAULT 1,
status varchar(30) NOT NULL DEFAULT 'ready',
notes varchar(255) DEFAULT NULL,
created_by BIGINT DEFAULT NULL,
restored_by BIGINT DEFAULT NULL,
restored_at TIMESTAMP DEFAULT NULL,
created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
PRIMARY KEY (id),
CONSTRAINT fk_system_backups_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
);

CREATE TABLE users (
id BIGSERIAL NOT NULL,
tenant_id BIGINT NOT NULL DEFAULT 1,
username varchar(50) NOT NULL,
password varchar(255) NOT NULL,
full_name varchar(100) NOT NULL,
email varchar(100) DEFAULT NULL,
employee_id BIGINT DEFAULT NULL,
role VARCHAR(50) NOT NULL DEFAULT 'employee',
is_active SMALLINT NOT NULL DEFAULT 1,
created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
PRIMARY KEY (id),
CONSTRAINT uq_users_tenant_username UNIQUE (tenant_id,username),
CONSTRAINT uq_users_tenant_email UNIQUE (tenant_id,email),
CONSTRAINT fk_users_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
);

INSERT INTO tenants VALUES (1,'المؤسسة الافتراضية','default','active','2026-04-06 23:29:38','2026-04-06 23:29:38');

INSERT INTO institution_settings VALUES (1,1,'','','','',NULL,0,'daily','02:00',6,1,1,10,1,30,NULL,NULL,NULL,NULL,'2026-04-06 23:39:59');

