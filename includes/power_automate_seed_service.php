<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/business_logic.php';
require_once __DIR__ . '/../includes/functions.php';

function pa_seed_int(array $input, string $key, int $default): int
{
    if (!array_key_exists($key, $input)) {
        return $default;
    }

    $value = (int) $input[$key];
    return $value;
}

function pa_seed_bool(array $input, string $key, bool $default): bool
{
    if (!array_key_exists($key, $input)) {
        return $default;
    }

    return filter_var($input[$key], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? $default;
}

function pa_seed_pick(array $items)
{
    if ($items === []) {
        return null;
    }

    return $items[array_rand($items)];
}

function pa_seed_random_money(float $min, float $max): float
{
    if ($max < $min) {
        $max = $min;
    }

    $value = $min + (mt_rand(0, 10000) / 10000) * ($max - $min);
    return round($value, 2);
}

function pa_seed_resolve_admin_password(array $options): string
{
    $password = trim((string) ($options['admin_password'] ?? ''));
    if ($password === '') {
        $password = trim((string) getenv('POWER_AUTOMATE_DEFAULT_ADMIN_PASSWORD'));
    }

    if ($password === '') {
        throw new RuntimeException(
            'No active admin user exists for this tenant. Provide admin_password in the payload or set POWER_AUTOMATE_DEFAULT_ADMIN_PASSWORD.'
        );
    }

    return $password;
}

function pa_seed_resolve_admin_user(PDO $pdo, int $tenantId, array $options = []): int
{
    $stmt = $pdo->prepare("SELECT id FROM users WHERE tenant_id = ? AND role = 'admin' AND is_active = 1 ORDER BY id ASC LIMIT 1");
    $stmt->execute([$tenantId]);
    $adminId = (int) $stmt->fetchColumn();
    if ($adminId > 0) {
        return $adminId;
    }

    $username = trim((string) ($options['admin_username'] ?? ''));
    $fullName = trim((string) ($options['admin_full_name'] ?? ''));
    $email = trim((string) ($options['admin_email'] ?? ''));
    $passwordHash = password_hash(pa_seed_resolve_admin_password($options), PASSWORD_DEFAULT);

    if ($username === '') {
        $username = 'admin';
    }
    if ($fullName === '') {
        $fullName = 'System Admin';
    }
    if ($email === '') {
        $email = 'admin@tenant.local';
    }

    $insert = $pdo->prepare("
        INSERT INTO users (tenant_id, username, password, full_name, email, role, is_active)
        VALUES (?, ?, ?, ?, ?, 'admin', 1)
        ON CONFLICT (tenant_id, username) DO NOTHING
    ");
    $insert->execute([$tenantId, $username, $passwordHash, $fullName, $email]);

    $stmt->execute([$tenantId]);
    $adminId = (int) $stmt->fetchColumn();
    if ($adminId <= 0) {
        throw new RuntimeException('Unable to resolve admin user for tenant.');
    }

    return $adminId;
}

function pa_seed_assert_tenant_exists(PDO $pdo, int $tenantId): void
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM tenants WHERE id = ?');
    $stmt->execute([$tenantId]);
    if ((int) $stmt->fetchColumn() <= 0) {
        throw new InvalidArgumentException("Tenant {$tenantId} does not exist.");
    }
}

function pa_seed_assert_api_access(PDO $pdo, int $tenantId): void
{
    $tableStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = current_schema() AND table_name = 'platform_tenants'
    ");
    $tableStmt->execute();
    if ((int) $tableStmt->fetchColumn() <= 0) {
        return;
    }

    $stmt = $pdo->prepare('SELECT allow_api_access FROM platform_tenants WHERE id = ? LIMIT 1');
    $stmt->execute([$tenantId]);
    $allow = $stmt->fetchColumn();

    if ($allow === false) {
        return;
    }

    if ((int) $allow !== 1) {
        throw new RuntimeException("API access is disabled for tenant {$tenantId}. Enable allow_api_access first.");
    }
}

function pa_seed_prepare_institution_settings(PDO $pdo, int $tenantId): void
{
    $stmt = $pdo->prepare("
        INSERT INTO institution_settings (
            tenant_id, shop_name_ar, shop_name_en, accounting_period_type, period_type,
            fiscal_year_start_month, allow_open_periods, require_period_closure
        )
        VALUES (?, ?, ?, 'monthly', 'monthly', 1, 0, 1)
        ON CONFLICT (tenant_id) DO UPDATE SET
            accounting_period_type = EXCLUDED.accounting_period_type,
            period_type = EXCLUDED.period_type,
            fiscal_year_start_month = EXCLUDED.fiscal_year_start_month,
            allow_open_periods = EXCLUDED.allow_open_periods,
            require_period_closure = EXCLUDED.require_period_closure
    ");
    $stmt->execute([$tenantId, 'مؤسسة تجريبية', 'Demo Tenant']);
}

function pa_seed_prepare_master_data(PDO $pdo, int $tenantId, int $adminId): array
{
    $departments = [
        'الغسيل',
        'التلميع',
        'الاستقبال',
        'المحاسبة',
    ];
    $employees = [
        ['name' => 'أحمد الفني', 'national_id' => '1000001001', 'salary_type' => 'mixed', 'base_salary' => 4800, 'commission' => 8],
        ['name' => 'محمد الغسيل', 'national_id' => '1000001002', 'salary_type' => 'mixed', 'base_salary' => 4200, 'commission' => 7],
        ['name' => 'خالد التلميع', 'national_id' => '1000001003', 'salary_type' => 'mixed', 'base_salary' => 5100, 'commission' => 10],
        ['name' => 'سعيد الاستقبال', 'national_id' => '1000001004', 'salary_type' => 'fixed', 'base_salary' => 3900, 'commission' => 0],
    ];
    $customers = [
        ['name' => 'عميل 1', 'phone' => '0507000001'],
        ['name' => 'عميل 2', 'phone' => '0507000002'],
        ['name' => 'عميل 3', 'phone' => '0507000003'],
        ['name' => 'عميل 4', 'phone' => '0507000004'],
        ['name' => 'عميل 5', 'phone' => '0507000005'],
        ['name' => 'عميل 6', 'phone' => '0507000006'],
        ['name' => 'عميل 7', 'phone' => '0507000007'],
        ['name' => 'عميل 8', 'phone' => '0507000008'],
        ['name' => 'عميل 9', 'phone' => '0507000009'],
        ['name' => 'عميل 10', 'phone' => '0507000010'],
    ];
    $cars = [
        ['plate' => 'AAA-101', 'car_name' => 'Toyota', 'car_type' => 'Camry', 'car_model' => '2022'],
        ['plate' => 'BBB-202', 'car_name' => 'Hyundai', 'car_type' => 'Sonata', 'car_model' => '2021'],
        ['plate' => 'CCC-303', 'car_name' => 'Honda', 'car_type' => 'Accord', 'car_model' => '2023'],
        ['plate' => 'DDD-404', 'car_name' => 'Kia', 'car_type' => 'K5', 'car_model' => '2022'],
        ['plate' => 'EEE-505', 'car_name' => 'Lexus', 'car_type' => 'ES', 'car_model' => '2020'],
        ['plate' => 'FFF-606', 'car_name' => 'Mazda', 'car_type' => '6', 'car_model' => '2021'],
        ['plate' => 'GGG-707', 'car_name' => 'Nissan', 'car_type' => 'Altima', 'car_model' => '2022'],
        ['plate' => 'HHH-808', 'car_name' => 'Chevrolet', 'car_type' => 'Malibu', 'car_model' => '2020'],
        ['plate' => 'III-909', 'car_name' => 'Ford', 'car_type' => 'Taurus', 'car_model' => '2019'],
        ['plate' => 'JJJ-010', 'car_name' => 'BMW', 'car_type' => '520', 'car_model' => '2023'],
    ];
    $services = [
        ['name' => 'غسيل خارجي', 'price' => 45, 'duration' => 30, 'commission' => 5],
        ['name' => 'غسيل داخلي', 'price' => 70, 'duration' => 40, 'commission' => 7],
        ['name' => 'تلميع خارجي', 'price' => 180, 'duration' => 90, 'commission' => 10],
        ['name' => 'تلميع كامل', 'price' => 320, 'duration' => 120, 'commission' => 12],
        ['name' => 'حماية سيراميك', 'price' => 550, 'duration' => 150, 'commission' => 12],
    ];
    $suppliers = [
        ['name' => 'مورد مواد التنظيف 1', 'phone' => '0518111001'],
        ['name' => 'مورد مواد التنظيف 2', 'phone' => '0518111002'],
        ['name' => 'مورد قطع التشغيل', 'phone' => '0518111003'],
    ];
    $products = [
        ['name' => 'شامبو غسيل', 'stock' => 400, 'min_stock' => 50, 'avg_cost' => 18, 'sell' => 35],
        ['name' => 'شمع تلميع', 'stock' => 250, 'min_stock' => 30, 'avg_cost' => 30, 'sell' => 55],
        ['name' => 'منظف داخلي', 'stock' => 220, 'min_stock' => 25, 'avg_cost' => 22, 'sell' => 45],
        ['name' => 'حماية سيراميك', 'stock' => 120, 'min_stock' => 20, 'avg_cost' => 120, 'sell' => 220],
    ];
    $expenseCategories = [
        ['name' => 'إيجار', 'name_en' => 'Rent'],
        ['name' => 'كهرباء وماء', 'name_en' => 'Utilities'],
        ['name' => 'تشغيل', 'name_en' => 'Operations'],
        ['name' => 'تسويق', 'name_en' => 'Marketing'],
    ];

    ensure_default_accounts($pdo);
    pa_seed_prepare_institution_settings($pdo, $tenantId);

    $depStmt = $pdo->prepare("
        INSERT INTO departments (tenant_id, name, name_en, description, is_active)
        VALUES (?, ?, ?, ?, 1)
        ON CONFLICT DO NOTHING
    ");
    foreach ($departments as $name) {
        $depStmt->execute([$tenantId, $name, $name, $name . ' department']);
    }

    $empStmt = $pdo->prepare("
        INSERT INTO employees (
            tenant_id, name, national_id, phone, email, salary_type, base_salary,
            commission_percentage, hire_date, is_active
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ON CONFLICT (tenant_id, national_id) DO UPDATE SET
            name = EXCLUDED.name,
            salary_type = EXCLUDED.salary_type,
            base_salary = EXCLUDED.base_salary,
            commission_percentage = EXCLUDED.commission_percentage,
            is_active = 1
    ");
    $empIndex = 0;
    foreach ($employees as $employee) {
        $empIndex++;
        $empStmt->execute([
            $tenantId,
            $employee['name'],
            $employee['national_id'],
            '0542000' . str_pad((string) $empIndex, 3, '0', STR_PAD_LEFT),
            'employee' . $empIndex . '@tenant.local',
            $employee['salary_type'],
            $employee['base_salary'],
            $employee['commission'],
            date('Y-m-d', strtotime('-2 years')),
        ]);
    }

    $custStmt = $pdo->prepare("
        INSERT INTO customers (tenant_id, name, phone, customer_type, address, total_credit, is_active)
        VALUES (?, ?, ?, 'regular', ?, 0, 1)
        ON CONFLICT DO NOTHING
    ");
    foreach ($customers as $customer) {
        $custStmt->execute([$tenantId, $customer['name'], $customer['phone'], 'الرياض']);
    }

    $customerIdsStmt = $pdo->prepare('SELECT id FROM customers WHERE tenant_id = ? ORDER BY id ASC');
    $customerIdsStmt->execute([$tenantId]);
    $customerIds = array_map('intval', $customerIdsStmt->fetchAll(PDO::FETCH_COLUMN));

    $carStmt = $pdo->prepare("
        INSERT INTO customer_cars (tenant_id, customer_id, plate_number, car_name, car_type, car_model, is_active)
        VALUES (?, ?, ?, ?, ?, ?, 1)
        ON CONFLICT DO NOTHING
    ");
    foreach ($customerIds as $idx => $customerId) {
        $car = $cars[$idx % count($cars)];
        $carStmt->execute([$tenantId, $customerId, $car['plate'] . '-' . ($idx + 1), $car['car_name'], $car['car_type'], $car['car_model']]);
    }

    $serviceStmt = $pdo->prepare("
        INSERT INTO services (tenant_id, department_id, name, name_en, description, price, duration_minutes, commission_percentage, is_active, is_fixed_price)
        VALUES (?, NULL, ?, ?, ?, ?, ?, ?, 1, 1)
        ON CONFLICT DO NOTHING
    ");
    foreach ($services as $service) {
        $serviceStmt->execute([$tenantId, $service['name'], $service['name'], $service['name'], $service['price'], $service['duration'], $service['commission']]);
    }

    $supStmt = $pdo->prepare("
        INSERT INTO suppliers (tenant_id, name, contact_person, phone, email, address, is_active)
        VALUES (?, ?, ?, ?, ?, ?, 1)
        ON CONFLICT DO NOTHING
    ");
    foreach ($suppliers as $idx => $supplier) {
        $supStmt->execute([$tenantId, $supplier['name'], 'Contact ' . ($idx + 1), $supplier['phone'], 'supplier' . ($idx + 1) . '@tenant.local', 'الرياض']);
    }

    $supplierIdStmt = $pdo->prepare('SELECT id FROM suppliers WHERE tenant_id = ? ORDER BY id ASC');
    $supplierIdStmt->execute([$tenantId]);
    $supplierIds = array_map('intval', $supplierIdStmt->fetchAll(PDO::FETCH_COLUMN));
    $defaultSupplierId = $supplierIds !== [] ? $supplierIds[0] : null;

    $productStmt = $pdo->prepare("
        INSERT INTO products (
            tenant_id, name, name_en, description, unit, current_stock, min_stock, avg_cost, selling_price, supplier_id, is_active
        ) VALUES (?, ?, ?, ?, 'قطعة', ?, ?, ?, ?, ?, 1)
        ON CONFLICT DO NOTHING
    ");
    foreach ($products as $product) {
        $productStmt->execute([
            $tenantId,
            $product['name'],
            $product['name'],
            $product['name'],
            $product['stock'],
            $product['min_stock'],
            $product['avg_cost'],
            $product['sell'],
            $defaultSupplierId,
        ]);
    }

    $categoryStmt = $pdo->prepare("
        INSERT INTO expense_categories (tenant_id, name, name_en, description, is_active)
        VALUES (?, ?, ?, ?, 1)
        ON CONFLICT DO NOTHING
    ");
    foreach ($expenseCategories as $category) {
        $categoryStmt->execute([$tenantId, $category['name'], $category['name_en'], $category['name']]);
    }

    $employeeIdsStmt = $pdo->prepare('SELECT id FROM employees WHERE tenant_id = ? AND is_active = 1 ORDER BY id ASC');
    $employeeIdsStmt->execute([$tenantId]);
    $employeeIds = array_map('intval', $employeeIdsStmt->fetchAll(PDO::FETCH_COLUMN));

    $serviceRowsStmt = $pdo->prepare('SELECT id, name, price FROM services WHERE tenant_id = ? AND is_active = 1 ORDER BY id ASC');
    $serviceRowsStmt->execute([$tenantId]);
    $serviceRows = $serviceRowsStmt->fetchAll(PDO::FETCH_ASSOC);

    $productRowsStmt = $pdo->prepare('SELECT id, name, avg_cost, selling_price FROM products WHERE tenant_id = ? AND is_active = 1 ORDER BY id ASC');
    $productRowsStmt->execute([$tenantId]);
    $productRows = $productRowsStmt->fetchAll(PDO::FETCH_ASSOC);

    $categoryIdsStmt = $pdo->prepare('SELECT id FROM expense_categories WHERE tenant_id = ? AND is_active = 1 ORDER BY id ASC');
    $categoryIdsStmt->execute([$tenantId]);
    $categoryIds = array_map('intval', $categoryIdsStmt->fetchAll(PDO::FETCH_COLUMN));

    $carsByCustomerStmt = $pdo->prepare('SELECT customer_id, id FROM customer_cars WHERE tenant_id = ? AND is_active = 1 ORDER BY id ASC');
    $carsByCustomerStmt->execute([$tenantId]);
    $carsByCustomer = [];
    foreach ($carsByCustomerStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $customerId = (int) $row['customer_id'];
        $carsByCustomer[$customerId][] = (int) $row['id'];
    }

    return [
        'admin_id' => $adminId,
        'customer_ids' => $customerIds,
        'employee_ids' => $employeeIds,
        'supplier_ids' => $supplierIds,
        'service_rows' => $serviceRows,
        'product_rows' => $productRows,
        'expense_category_ids' => $categoryIds,
        'cars_by_customer' => $carsByCustomer,
    ];
}

function pa_seed_ensure_periods(PDO $pdo, int $tenantId, int $fiscalYear, int $nextYearMonths): int
{
    $inserted = 0;
    $stmt = $pdo->prepare("
        INSERT INTO accounting_periods (tenant_id, fiscal_year, period_name, period_type, period_value, start_date, end_date, status)
        VALUES (?, ?, ?, 'monthly', ?, ?, ?, 'open')
        ON CONFLICT (tenant_id, fiscal_year, period_type, period_value) DO UPDATE
            SET start_date = EXCLUDED.start_date,
                end_date = EXCLUDED.end_date
        WHERE accounting_periods.status = 'open'
    ");

    for ($month = 1; $month <= 12; $month++) {
        $startDate = sprintf('%04d-%02d-01', $fiscalYear, $month);
        $endDate = date('Y-m-t', strtotime($startDate));
        $stmt->execute([
            $tenantId,
            $fiscalYear,
            'Month ' . $month . ' ' . $fiscalYear,
            $month,
            $startDate,
            $endDate,
        ]);
        $inserted += $stmt->rowCount() > 0 ? 1 : 0;
    }

    $nextYear = $fiscalYear + 1;
    $limit = max(0, min(12, $nextYearMonths));
    for ($month = 1; $month <= $limit; $month++) {
        $startDate = sprintf('%04d-%02d-01', $nextYear, $month);
        $endDate = date('Y-m-t', strtotime($startDate));
        $stmt->execute([
            $tenantId,
            $nextYear,
            'Month ' . $month . ' ' . $nextYear,
            $month,
            $startDate,
            $endDate,
        ]);
        $inserted += $stmt->rowCount() > 0 ? 1 : 0;
    }

    return $inserted;
}

function pa_seed_clear_transactions(PDO $pdo, int $tenantId): void
{
    $tables = [
        'annual_closing_approvals',
        'annual_closing_sample_reviews',
        'post_closing_tasks',
        'annual_closing_entries',
        'annual_closing_steps',
        'annual_closing_batches',
        'period_locks',
        'journal_entry_lines',
        'journal_entries',
        'customer_payments',
        'invoice_items',
        'invoices',
        'purchase_items',
        'purchases',
        'expenses',
        'employee_salary_payments',
        'employee_advances',
        'employee_penalties',
    ];

    foreach ($tables as $table) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM information_schema.tables
            WHERE table_schema = current_schema() AND table_name = ?
        ");
        $stmt->execute([$table]);
        if ((int) $stmt->fetchColumn() <= 0) {
            continue;
        }

        if (!table_has_tenant($pdo, $table)) {
            continue;
        }

        $delete = $pdo->prepare("DELETE FROM {$table} WHERE tenant_id = ?");
        $delete->execute([$tenantId]);
    }
}

function pa_seed_generate_invoice(PDO $pdo, int $tenantId, array $master, DateTimeImmutable $date): array
{
    $customerId = (int) pa_seed_pick($master['customer_ids']);
    $employeeId = (int) pa_seed_pick($master['employee_ids']);
    $carOptions = $master['cars_by_customer'][$customerId] ?? [];
    $customerCarId = $carOptions !== [] ? (int) pa_seed_pick($carOptions) : null;

    $service = pa_seed_pick($master['service_rows']);
    if (!$service) {
        throw new RuntimeException('No active services available.');
    }
    $items = [[
        'type' => 'service',
        'id' => (int) $service['id'],
        'name' => (string) $service['name'],
        'quantity' => 1,
        'price' => pa_seed_random_money((float) $service['price'] * 0.9, (float) $service['price'] * 1.15),
    ]];

    if (mt_rand(1, 100) <= 35 && $master['product_rows'] !== []) {
        $product = pa_seed_pick($master['product_rows']);
        $qty = mt_rand(1, 2);
        $items[] = [
            'type' => 'product',
            'id' => (int) $product['id'],
            'name' => (string) $product['name'],
            'quantity' => $qty,
            'price' => pa_seed_random_money((float) $product['selling_price'] * 0.95, (float) $product['selling_price'] * 1.1),
            'product_used' => $qty,
        ];
    }

    $estimatedTotal = 0.0;
    foreach ($items as $item) {
        $estimatedTotal += (float) $item['quantity'] * (float) $item['price'];
    }
    $estimatedTotal = round($estimatedTotal, 2);

    $paymentMode = mt_rand(1, 100);
    $cashPaid = 0.0;
    $networkPaid = 0.0;
    if ($paymentMode <= 55) {
        $cashPaid = $estimatedTotal;
    } elseif ($paymentMode <= 75) {
        $networkPaid = $estimatedTotal;
    } elseif ($paymentMode <= 90) {
        $cashPaid = round($estimatedTotal * (mt_rand(40, 80) / 100), 2);
    }

    return create_invoice_transaction($pdo, [
        'tenant_id' => $tenantId,
        'customer_id' => $customerId,
        'customer_car_id' => $customerCarId,
        'employee_id' => $employeeId,
        'invoice_date' => $date->format('Y-m-d H:i:s'),
        'discount' => 0,
        'cash_paid' => $cashPaid,
        'network_paid' => $networkPaid,
        'notes' => 'Seeded via Power Automate',
        'created_by' => $master['admin_id'],
        'items' => $items,
    ]);
}

function pa_seed_generate_purchase(PDO $pdo, int $tenantId, array $master, DateTimeImmutable $date, int $serial): array
{
    $supplierId = (int) pa_seed_pick($master['supplier_ids']);
    $items = [];
    $productRows = $master['product_rows'];
    shuffle($productRows);
    $itemCount = min(count($productRows), mt_rand(1, 3));
    for ($i = 0; $i < $itemCount; $i++) {
        $product = $productRows[$i];
        $qty = mt_rand(5, 25);
        $unitCost = pa_seed_random_money((float) $product['avg_cost'] * 0.92, (float) $product['avg_cost'] * 1.08);
        $items[] = [
            'product_id' => (int) $product['id'],
            'item_name' => (string) $product['name'],
            'quantity' => $qty,
            'unit_cost' => $unitCost,
            'notes' => 'Seeded stock replenishment',
        ];
    }

    $paymentMethod = mt_rand(1, 100) <= 60 ? 'cash' : 'network';
    $paidRatio = mt_rand(60, 100) / 100;

    $estimatedTotal = 0.0;
    foreach ($items as $item) {
        $estimatedTotal += $item['quantity'] * $item['unit_cost'];
    }
    $estimatedTotal = round($estimatedTotal, 2);
    $paidAmount = round($estimatedTotal * $paidRatio, 2);
    $cashPaid = $paymentMethod === 'cash' ? $paidAmount : 0.0;
    $networkPaid = $paymentMethod === 'network' ? $paidAmount : 0.0;

    return record_purchase($pdo, [
        'tenant_id' => $tenantId,
        'supplier_id' => $supplierId,
        'paper_invoice_number' => 'PA-' . $date->format('Ym') . '-' . str_pad((string) $serial, 5, '0', STR_PAD_LEFT),
        'purchase_date' => $date->format('Y-m-d'),
        'received_date' => $date->format('Y-m-d'),
        'payment_method' => $paymentMethod,
        'cash_paid' => $cashPaid,
        'network_paid' => $networkPaid,
        'notes' => 'Seeded via Power Automate',
        'created_by' => $master['admin_id'],
        'items' => $items,
    ]);
}

function pa_seed_generate_expense(PDO $pdo, int $tenantId, array $master, DateTimeImmutable $date): array
{
    $categoryId = (int) pa_seed_pick($master['expense_category_ids']);
    $amount = pa_seed_random_money(120, 2800);
    $paymentMethod = mt_rand(1, 100) <= 55 ? 'cash' : 'network';

    return record_expense_transaction($pdo, [
        'tenant_id' => $tenantId,
        'category_id' => $categoryId,
        'amount' => $amount,
        'expense_date' => $date->format('Y-m-d'),
        'description' => 'Seeded operational expense',
        'reference_number' => 'EXP-' . $date->format('Ym') . '-' . mt_rand(1000, 9999),
        'payment_method' => $paymentMethod,
        'paid_by' => $master['admin_id'],
        'created_by' => $master['admin_id'],
    ]);
}

function pa_seed_generate_payroll(PDO $pdo, int $tenantId, array $master, string $month): int
{
    $created = 0;
    foreach ($master['employee_ids'] as $employeeId) {
        try {
            record_employee_salary_payment($pdo, [
                'tenant_id' => $tenantId,
                'employee_id' => (int) $employeeId,
                'month' => $month,
                'payment_method' => mt_rand(1, 100) <= 65 ? 'cash' : 'network',
                'notes' => 'Seeded payroll',
                'paid_by' => $master['admin_id'],
                'created_by' => $master['admin_id'],
            ]);
            $created++;
        } catch (Throwable $e) {
            if (strpos($e->getMessage(), 'تم صرف راتب') === false) {
                throw $e;
            }
        }
    }

    return $created;
}

function pa_seed_execute(PDO $pdo, array $options): array
{
    $tenantId = pa_seed_int($options, 'tenant_id', 1);
    $fiscalYear = pa_seed_int($options, 'fiscal_year', ((int) date('Y')) - 1);
    $monthsToSeed = max(1, min(12, pa_seed_int($options, 'months_to_seed', 12)));
    $nextYearMonths = max(0, min(12, pa_seed_int($options, 'next_year_months', 4)));
    $invoicesPerMonth = max(1, pa_seed_int($options, 'invoices_per_month', 18));
    $purchasesPerMonth = max(0, pa_seed_int($options, 'purchases_per_month', 4));
    $expensesPerMonth = max(0, pa_seed_int($options, 'expenses_per_month', 6));
    $includePayroll = pa_seed_bool($options, 'include_payroll', true);
    $resetTransactions = pa_seed_bool($options, 'reset_transactions', false);

    pa_seed_assert_tenant_exists($pdo, $tenantId);
    pa_seed_assert_api_access($pdo, $tenantId);

    if ($resetTransactions) {
        pa_seed_clear_transactions($pdo, $tenantId);
    }

    $adminId = pa_seed_resolve_admin_user($pdo, $tenantId, $options);
    $master = pa_seed_prepare_master_data($pdo, $tenantId, $adminId);
    $periodUpdates = pa_seed_ensure_periods($pdo, $tenantId, $fiscalYear, $nextYearMonths);

    $summary = [
        'tenant_id' => $tenantId,
        'fiscal_year' => $fiscalYear,
        'period_rows_created_or_updated' => $periodUpdates,
        'invoice_count' => 0,
        'purchase_count' => 0,
        'expense_count' => 0,
        'payroll_count' => 0,
        'errors' => [],
    ];

    $purchaseSerial = 1;
    for ($month = 1; $month <= $monthsToSeed; $month++) {
        for ($i = 0; $i < $invoicesPerMonth; $i++) {
            try {
                $day = mt_rand(1, 28);
                $hour = mt_rand(8, 20);
                $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', sprintf('%04d-%02d-%02d %02d:00:00', $fiscalYear, $month, $day, $hour));
                pa_seed_generate_invoice($pdo, $tenantId, $master, $date ?: new DateTimeImmutable());
                $summary['invoice_count']++;
            } catch (Throwable $e) {
                $summary['errors'][] = 'invoice m' . $month . ': ' . $e->getMessage();
            }
        }

        for ($i = 0; $i < $purchasesPerMonth; $i++) {
            try {
                $day = mt_rand(1, 28);
                $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', sprintf('%04d-%02d-%02d 10:00:00', $fiscalYear, $month, $day));
                pa_seed_generate_purchase($pdo, $tenantId, $master, $date ?: new DateTimeImmutable(), $purchaseSerial++);
                $summary['purchase_count']++;
            } catch (Throwable $e) {
                $summary['errors'][] = 'purchase m' . $month . ': ' . $e->getMessage();
            }
        }

        for ($i = 0; $i < $expensesPerMonth; $i++) {
            try {
                $day = mt_rand(1, 28);
                $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', sprintf('%04d-%02d-%02d 12:00:00', $fiscalYear, $month, $day));
                pa_seed_generate_expense($pdo, $tenantId, $master, $date ?: new DateTimeImmutable());
                $summary['expense_count']++;
            } catch (Throwable $e) {
                $summary['errors'][] = 'expense m' . $month . ': ' . $e->getMessage();
            }
        }

        if ($includePayroll) {
            try {
                $summary['payroll_count'] += pa_seed_generate_payroll($pdo, $tenantId, $master, sprintf('%04d-%02d', $fiscalYear, $month));
            } catch (Throwable $e) {
                $summary['errors'][] = 'payroll m' . $month . ': ' . $e->getMessage();
            }
        }
    }

    $summary['error_count'] = count($summary['errors']);
    $summary['status'] = $summary['error_count'] === 0 ? 'ok' : 'partial';

    return $summary;
}
