CREATE TABLE IF NOT EXISTS fixed_asset_categories (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    name VARCHAR(100) NOT NULL,
    name_en VARCHAR(100),
    useful_life_months INTEGER NOT NULL DEFAULT 60,
    depreciation_method VARCHAR(20) NOT NULL DEFAULT 'straight_line',
    depreciation_rate DECIMAL(5,2) DEFAULT NULL,
    account_code VARCHAR(20) NOT NULL,
    accumulated_depreciation_account_code VARCHAR(20) NOT NULL,
    depreciation_expense_account_code VARCHAR(20) NOT NULL,
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_fixed_asset_categories_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id)
);

CREATE TABLE IF NOT EXISTS fixed_assets (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    asset_code VARCHAR(50) NOT NULL,
    asset_name VARCHAR(150) NOT NULL,
    asset_type VARCHAR(50) NOT NULL,
    category_id INTEGER,
    serial_number VARCHAR(100),
    manufacturer VARCHAR(100),
    model VARCHAR(100),
    purchase_date DATE NOT NULL,
    purchase_cost DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    salvage_value DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    useful_life_months INTEGER NOT NULL DEFAULT 60,
    depreciation_method VARCHAR(20) NOT NULL DEFAULT 'straight_line',
    depreciation_rate DECIMAL(5,2) DEFAULT NULL,
    accumulated_depreciation DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    net_book_value DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    location VARCHAR(100),
    custodian_id INTEGER,
    notes TEXT,
    is_active SMALLINT NOT NULL DEFAULT 1,
    disposed SMALLINT NOT NULL DEFAULT 0,
    disposed_date DATE,
    disposal_reason TEXT,
    disposal_proceeds DECIMAL(14,2) DEFAULT 0.00,
    created_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_fixed_assets_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id),
    CONSTRAINT fk_fixed_assets_category FOREIGN KEY (category_id) REFERENCES fixed_asset_categories(id),
    CONSTRAINT fk_fixed_assets_custodian FOREIGN KEY (custodian_id) REFERENCES employees(id),
    CONSTRAINT fk_fixed_assets_created_by FOREIGN KEY (created_by) REFERENCES users(id),
    CONSTRAINT uq_fixed_assets_tenant_code UNIQUE (tenant_id, asset_code)
);

CREATE TABLE IF NOT EXISTS fixed_asset_movements (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    asset_id INTEGER NOT NULL,
    movement_type VARCHAR(50) NOT NULL,
    movement_date DATE NOT NULL,
    amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    accumulated_depreciation_change DECIMAL(14,2) DEFAULT 0.00,
    reason TEXT,
    reference_number VARCHAR(50),
    notes TEXT,
    created_by INTEGER NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_asset_movements_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id),
    CONSTRAINT fk_asset_movements_asset FOREIGN KEY (asset_id) REFERENCES fixed_assets(id),
    CONSTRAINT fk_asset_movements_created_by FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS depreciation_entries (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL DEFAULT 1,
    asset_id INTEGER NOT NULL,
    entry_month CHAR(7) NOT NULL,
    depreciation_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    accumulated_depreciation DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    net_book_value DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    journal_entry_id INTEGER,
    is_posted SMALLINT NOT NULL DEFAULT 0,
    posted_at TIMESTAMP,
    posted_by INTEGER,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_depreciation_entries_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id),
    CONSTRAINT fk_depreciation_entries_asset FOREIGN KEY (asset_id) REFERENCES fixed_assets(id),
    CONSTRAINT fk_depreciation_entries_journal FOREIGN KEY (journal_entry_id) REFERENCES journal_entries(id),
    CONSTRAINT fk_depreciation_entries_posted_by FOREIGN KEY (posted_by) REFERENCES users(id),
    CONSTRAINT uq_depreciation_entries_asset_month UNIQUE (asset_id, entry_month)
);

CREATE INDEX IF NOT EXISTS idx_fixed_assets_tenant ON fixed_assets(tenant_id);
CREATE INDEX IF NOT EXISTS idx_fixed_assets_code ON fixed_assets(asset_code);
CREATE INDEX IF NOT EXISTS idx_fixed_asset_categories_tenant ON fixed_asset_categories(tenant_id);
CREATE INDEX IF NOT EXISTS idx_depreciation_entries_asset_month ON depreciation_entries(asset_id, entry_month);

INSERT INTO accounts (tenant_id, account_code, account_name, account_type, is_system)
SELECT 1, '1500', 'Fixed Assets', 'asset', 1
WHERE NOT EXISTS (
    SELECT 1 FROM accounts WHERE tenant_id = 1 AND account_code = '1500'
);

INSERT INTO accounts (tenant_id, account_code, account_name, account_type, is_system)
SELECT 1, '1200-AD', 'Accumulated Depreciation', 'asset', 1
WHERE NOT EXISTS (
    SELECT 1 FROM accounts WHERE tenant_id = 1 AND account_code = '1200-AD'
);

INSERT INTO fixed_asset_categories (
    tenant_id, name, name_en, useful_life_months, depreciation_method, depreciation_rate,
    account_code, accumulated_depreciation_account_code, depreciation_expense_account_code, is_active
)
SELECT 1, 'General Fixed Assets', 'General Fixed Assets', 60, 'straight_line', NULL, '1500', '1200-AD', '5200', 1
WHERE NOT EXISTS (
    SELECT 1 FROM fixed_asset_categories WHERE tenant_id = 1 AND name_en = 'General Fixed Assets'
);
