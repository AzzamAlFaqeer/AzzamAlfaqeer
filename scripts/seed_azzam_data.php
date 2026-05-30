<?php
require_once dirname(__DIR__) . '/config/database.php';

echo "=== Current Tenants ===\n";
$stmt = $pdo->query("SELECT id, name, slug FROM tenants ORDER BY id DESC LIMIT 5");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']}, Name: {$row['name']}, Slug: {$row['slug']}\n";
}

$stmt = $pdo->query("SELECT MAX(id) as max_id FROM tenants");
$maxId = (int) $stmt->fetchColumn();
$tenantId = $maxId > 0 ? $maxId : 1;

echo "\n=== Seeding data for tenant ID: $tenantId ===\n";

$pdo->exec("SET search_path TO public");

$seedPassword = trim((string) ($argv[1] ?? getenv('DEMO_SEED_PASSWORD') ?: ''));
$generatedPassword = false;
if ($seedPassword === '') {
    $seedPassword = bin2hex(random_bytes(8));
    $generatedPassword = true;
}

$passwordHash = password_hash($seedPassword, PASSWORD_DEFAULT);
echo "Using demo seed password for inserted users: {$seedPassword}\n";
if ($generatedPassword) {
    echo "[INFO] Password was generated automatically for this run. Store it securely.\n";
}

echo "Deleting existing data for clean seeding...\n";
try { $pdo->exec("DELETE FROM journal_entry_lines WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM journal_entries WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM invoice_items WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM invoices WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM expenses WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM purchase_items WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM purchases WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM customer_payments WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM products WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM suppliers WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM services WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM departments WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM employees WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM customer_cars WHERE customer_id IN (SELECT id FROM customers WHERE tenant_id = $tenantId)"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM customers WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM expense_categories WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM accounts WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM accounting_periods WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM employee_salary_payments WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM employee_advances WHERE tenant_id = $tenantId"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM users WHERE tenant_id = $tenantId AND username != 'admin'"); } catch (Exception $e) {}

echo "Inserting users...\n";
$usersData = [
    ['admin', 'أحمد محمد', 'ahmed@azzam.com', 'admin'],
    ['receptionist', 'فاطمة علي', 'fatima@azzam.com', 'employee'],
    ['accountant', 'خالد سعيد', 'khaled@azzam.com', 'accountant'],
];
foreach ($usersData as $user) {
    $pdo->exec("INSERT INTO users (tenant_id, username, password, full_name, email, role, is_active)
                VALUES ($tenantId, '$user[0]', '$passwordHash', '$user[1]', '$user[2]', '$user[3]', 1)
                ON CONFLICT (tenant_id, username) DO NOTHING");
}

echo "Inserting institution settings...\n";
$pdo->exec("INSERT INTO institution_settings (tenant_id, shop_name_ar, shop_name_en, address_ar, phone, email, tax_number, fiscal_year_start_month, accounting_period_type)
            VALUES ($tenantId, 'مؤسسة عزام', 'Azzam Institution', 'الرياض، حي العليا', '0551234567', 'info@azzam.com', '1234567890', 1, 'monthly')
            ON CONFLICT (tenant_id) DO UPDATE SET shop_name_ar = EXCLUDED.shop_name_ar");

echo "Inserting customers...\n";
$customersData = [
    ['أحمد بن سلمان', '0501111111', 'regular'],
    ['محمد العتيبي', '0502222222', 'vip'],
    ['خالد الدوسري', '0503333333', 'regular'],
    ['عبدالله القحطاني', '0504444444', 'vip'],
    ['سارة الشهري', '0505555555', 'regular'],
    ['نورة المالكي', '0506666666', 'regular'],
    ['فهد السالم', '0507777777', 'vip'],
    ['ريم الغامدي', '0508888888', 'regular'],
];
foreach ($customersData as $cust) {
    $pdo->exec("INSERT INTO customers (tenant_id, name, phone, customer_type, address, total_credit, is_active)
                VALUES ($tenantId, '$cust[0]', '$cust[1]', '$cust[2]', 'الرياض', 0, 1)
                ON CONFLICT DO NOTHING");
}

$stmt = $pdo->query("SELECT id FROM customers WHERE tenant_id = $tenantId ORDER BY id");
$customerIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo "Inserting customer cars...\n";
$carsData = [
    ['toyota', 'camry', '2023', 'أبيض', 'ABC 123'],
    ['mercedes', 'e300', '2022', 'أسود', 'DEF 456'],
    ['bmw', '520i', '2023', 'فضي', 'GHI 789'],
    ['lexus', 'es350', '2021', 'ذهبي', 'JKL 012'],
    ['honda', 'accord', '2022', 'أحمر', 'MNO 345'],
];
foreach ($customerIds as $ci => $cid) {
    if ($ci >= count($carsData)) break;
    $car = $carsData[$ci];
    $pdo->exec("INSERT INTO customer_cars (tenant_id, customer_id, car_name, car_type, car_model, car_color, plate_number, is_active)
                VALUES ($tenantId, $cid, '$car[0]', '$car[1]', '$car[2]', '$car[3]', '$car[4]', 1)
                ON CONFLICT DO NOTHING");
}

echo "Inserting employees...\n";
$employeesData = [
    ['أحمد الفني', '1000000001', '0541111111', 'mixed', 5000, 10],
    ['محمد المغسلة', '1000000002', '0542222222', 'mixed', 4500, 8],
    ['عبدالله التلميع', '1000000003', '0543333333', 'mixed', 5500, 12],
    ['خالد الاستقبال', '1000000004', '0544444444', 'fixed', 4000, 0],
    ['سعيد الضبط', '1000000005', '0545555555', 'mixed', 4800, 7],
];
foreach ($employeesData as $emp) {
    $pdo->exec("INSERT INTO employees (tenant_id, name, national_id, phone, email, salary_type, base_salary, commission_percentage, hire_date, is_active)
                VALUES ($tenantId, '$emp[0]', '$emp[1]', '$emp[2]', 'emp@azzam.com', '$emp[3]', $emp[4], $emp[5], '2024-01-01', 1)
                ON CONFLICT DO NOTHING");
}

echo "Inserting departments...\n";
$deptData = [
    ['الغسيل', 'Wash Department'],
    ['التلميع', 'Polishing Department'],
    ['الاستقبال', 'Reception'],
    ['المحاسبة', 'Accounting'],
];
foreach ($deptData as $dept) {
    $pdo->exec("INSERT INTO departments (tenant_id, name, name_en, description, is_active)
                VALUES ($tenantId, '$dept[0]', '$dept[1]', 'قسم $dept[0]', 1)
                ON CONFLICT DO NOTHING");
}

$stmt = $pdo->query("SELECT id FROM departments WHERE tenant_id = $tenantId ORDER BY id");
$deptIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo "Inserting services...\n";
$servicesData = [
    ['غسيل خارجي', 'External Wash', 50, 30, 5],
    ['غسيل داخلي كامل', 'Full Interior Wash', 80, 45, 8],
    ['تلميع خارجي', 'External Polishing', 200, 90, 10],
    ['تلميع داخلي', 'Internal Polishing', 150, 60, 8],
    ['تنظيف جلود', 'Leather Cleaning', 120, 60, 7],
    ['حماية سيراميك', 'Ceramic Protection', 500, 120, 12],
    ['إصلاح خدوش', 'Scratch Repair', 300, 90, 10],
    ['تنظيف المحرك', 'Engine Cleaning', 100, 45, 6],
];
$deptIdx = 0;
foreach ($servicesData as $svc) {
    $did = $deptIds[$deptIdx % count($deptIds)] ?? null;
    $pdo->exec("INSERT INTO services (tenant_id, department_id, name, name_en, description, price, duration_minutes, commission_percentage, is_active, is_fixed_price)
                VALUES ($tenantId, " . ($did ? $did : 'NULL') . ", '$svc[0]', '$svc[1]', 'خدمة $svc[0]', $svc[2], $svc[3], $svc[4], 1, 1)
                ON CONFLICT DO NOTHING");
    $deptIdx++;
}

$stmtSvc = $pdo->query("SELECT id, name, price FROM services WHERE tenant_id = $tenantId AND is_active = 1 ORDER BY id");
$services = $stmtSvc->fetchAll(PDO::FETCH_ASSOC);

echo "Inserting suppliers...\n";
$suppliersData = [
    ['شركة الخليج للكيماويات', 'أحمد المطيري', '0509999999', 'gulf@chem.com'],
    ['متجر التجهيزات', 'محمد القحطاني', '0518888888', 'equip@shop.com'],
    ['شركة البوليش العالمية', 'خالد العتيبي', '0527777777', 'polish@global.com'],
];
foreach ($suppliersData as $sup) {
    $pdo->exec("INSERT INTO suppliers (tenant_id, name, contact_person, phone, email, address, is_active)
                VALUES ($tenantId, '$sup[0]', '$sup[1]', '$sup[2]', '$sup[3]', 'الرياض', 1)
                ON CONFLICT DO NOTHING");
}

$stmt = $pdo->query("SELECT id FROM suppliers WHERE tenant_id = $tenantId ORDER BY id");
$suppliers = $stmt->fetchAll(PDO::FETCH_COLUMN);

$stmt = $pdo->query("SELECT id FROM suppliers WHERE tenant_id = $tenantId ORDER BY id LIMIT 1");
$supplierId = $stmt->fetchColumn() ?: null;

echo "Inserting products...\n";
$productsData = [
    ['شمع التلميع', 'Polish Wax', 'قطعة', 50, 10, 45, 75],
    ['منظف الجلود', 'Leather Cleaner', 'لتر', 30, 5, 35, 55],
    ['شامبو الغسيل', 'Wash Shampoo', 'لتر', 100, 20, 25, 40],
    ['واقي السيراميك', 'Ceramic Protectant', 'قطعة', 20, 3, 180, 300],
    ['منظف الزجاج', 'Glass Cleaner', 'لتر', 50, 10, 15, 25],
    ['مزيل الخدوش', 'Scratch Remover', 'قطعة', 15, 3, 50, 90],
];
foreach ($productsData as $prod) {
    $pdo->exec("INSERT INTO products (tenant_id, name, name_en, description, unit, current_stock, min_stock, avg_cost, selling_price, supplier_id, is_active)
                VALUES ($tenantId, '$prod[0]', '$prod[1]', 'منتج $prod[0]', '$prod[2]', $prod[3], $prod[4], $prod[5], $prod[6], " . ($supplierId ? $supplierId : 'NULL') . ", 1)
                ON CONFLICT DO NOTHING");
}

$stmtProds = $pdo->query("SELECT id, name, avg_cost FROM products WHERE tenant_id = $tenantId");
$products = $stmtProds->fetchAll(PDO::FETCH_ASSOC);

echo "Inserting expense categories...\n";
$expCatsData = [
    ['إيجار', 'Rent'],
    ['رواتب', 'Salaries'],
    ['كهرباء وماء', 'Utilities'],
    ['مصاريف تشغيلية', 'Operating Expenses'],
    ['صيانة', 'Maintenance'],
    ['تسويق', 'Marketing'],
];
foreach ($expCatsData as $cat) {
    $pdo->exec("INSERT INTO expense_categories (tenant_id, name, name_en, description, is_active)
                VALUES ($tenantId, '$cat[0]', '$cat[1]', 'مصروفات $cat[0]', 1)
                ON CONFLICT DO NOTHING");
}

$stmtCats = $pdo->query("SELECT id FROM expense_categories WHERE tenant_id = $tenantId");
$categories = $stmtCats->fetchAll(PDO::FETCH_COLUMN);

echo "Inserting accounts (Chart of Accounts)...\n";
$accountsData = [
    ['1000', 'الصندوق', 'asset'],
    ['1100', 'البنك', 'asset'],
    ['1200', 'العملاء', 'asset'],
    ['1300', 'المخزون', 'asset'],
    ['2000', 'الموردون', 'liability'],
    ['2100', 'ضريبة القيمة المضافة', 'liability'],
    ['3000', 'رأس المال', 'equity'],
    ['3100', 'الأرباح المبقاة', 'equity'],
    ['4000', 'إيرادات الغسيل', 'revenue'],
    ['4100', 'إيرادات التلميع', 'revenue'],
    ['5000', 'مصاريف الرواتب', 'expense'],
    ['5100', 'مصاريف الإيجار', 'expense'],
    ['5200', 'مصاريف الكهرباء', 'expense'],
    ['5300', 'مصاريف الصيانة', 'expense'],
];
foreach ($accountsData as $acc) {
    $pdo->exec("INSERT INTO accounts (tenant_id, account_code, account_name, account_type, is_system, is_active)
                VALUES ($tenantId, '$acc[0]', '$acc[1]', '$acc[2]', 1, 1)
                ON CONFLICT (tenant_id, account_code) DO NOTHING");
}

echo "Creating accounting periods for 2025...\n";
$monthNames = [
    ['01', 'يناير'], ['02', 'فبراير'], ['03', 'مارس'], ['04', 'أبريل'],
    ['05', 'مايو'], ['06', 'يونيو'], ['07', 'يوليو'], ['08', 'أغسطس'],
    ['09', 'سبتمبر'], ['10', 'أكتوبر'], ['11', 'نوفمبر'], ['12', 'ديسمبر']
];
$invoiceMonths = [];
for ($m = 1; $m <= 12; $m++) {
    $invoiceMonths[] = [
        str_pad($m, 2, '0', STR_PAD_LEFT),
        $monthNames[$m - 1][1],
        2025
    ];
}

foreach ($invoiceMonths as $i => $monthData) {
    $pv = $i + 1;
    $startDate = "2025-{$monthData[0]}-01";
    $endDate = date('Y-m-t', strtotime($startDate));
    $pdo->exec("INSERT INTO accounting_periods (tenant_id, fiscal_year, period_name, period_type, period_value, start_date, end_date, status)
                VALUES ($tenantId, 2025, '{$monthData[1]} 2025', 'monthly', $pv, '$startDate', '$endDate', 'open')
                ON CONFLICT (tenant_id, fiscal_year, period_type, period_value) DO UPDATE SET status = 'open'");
}

echo "Creating quarterly periods for 2025...\n";
$quarters = [
    ['01-01', '03-31', 'الربع الأول'],
    ['04-01', '06-30', 'الربع الثاني'],
    ['07-01', '09-30', 'الربع الثالث'],
    ['10-01', '12-31', 'الربع الرابع'],
];
foreach ($quarters as $i => $q) {
    $pv = $i + 1;
    $pdo->exec("INSERT INTO accounting_periods (tenant_id, fiscal_year, period_name, period_type, period_value, start_date, end_date, status)
                VALUES ($tenantId, 2025, '{$q[2]} 2025', 'quarterly', $pv, '2025-{$q[0]}', '2025-{$q[1]}', 'open')
                ON CONFLICT (tenant_id, fiscal_year, period_type, period_value) DO UPDATE SET status = 'open'");
}

echo "Creating annual period for 2025...\n";
$pdo->exec("INSERT INTO accounting_periods (tenant_id, fiscal_year, period_name, period_type, period_value, start_date, end_date, status)
            VALUES ($tenantId, 2025, 'السنة المالية 2025', 'annually', 1, '2025-01-01', '2025-12-31', 'open')
            ON CONFLICT (tenant_id, fiscal_year, period_type, period_value) DO UPDATE SET status = 'open'");

echo "Creating accounting periods for 2026...\n";
for ($m = 1; $m <= 4; $m++) {
    $monthStr = str_pad($m, 2, '0', STR_PAD_LEFT);
    $startDate = "2026-{$monthStr}-01";
    $endDate = date('Y-m-t', strtotime($startDate));
    $pdo->exec("INSERT INTO accounting_periods (tenant_id, fiscal_year, period_name, period_type, period_value, start_date, end_date, status)
                VALUES ($tenantId, 2026, '{$monthNames[$m - 1][1]} 2026', 'monthly', $m, '$startDate', '$endDate', 'open')
                ON CONFLICT (tenant_id, fiscal_year, period_type, period_value) DO UPDATE SET status = 'open'");
}

$stmtCust = $pdo->query("SELECT id FROM customers WHERE tenant_id = $tenantId ORDER BY id");
$customers = $stmtCust->fetchAll(PDO::FETCH_COLUMN);

$stmtEmp = $pdo->query("SELECT id FROM employees WHERE tenant_id = $tenantId ORDER BY id");
$employees = $stmtEmp->fetchAll(PDO::FETCH_COLUMN);

$stmtUser = $pdo->query("SELECT id FROM users WHERE tenant_id = $tenantId AND role = 'admin' LIMIT 1");
$adminUserId = $stmtUser->fetchColumn() ?: 1;

echo "Creating invoices and invoice items...\n";
$invoiceCount = 0;
foreach ($invoiceMonths as $monthData) {
    $invoicesPerMonth = rand(8, 15);
    for ($i = 0; $i < $invoicesPerMonth; $i++) {
        $invoiceNum = 'INV-2025' . $monthData[0] . str_pad($invoiceCount + 1, 4, '0', STR_PAD_LEFT);
        $invoiceDate = '2025-' . $monthData[0] . '-' . str_pad(rand(1, 28), 2, '0', STR_PAD_LEFT) . ' ' . str_pad(rand(8, 18), 2, '0', STR_PAD_LEFT) . ':00:00';
        $custId = $customers[array_rand($customers)];
        $empId = $employees[array_rand($employees)];
        
        $pdo->exec("INSERT INTO invoices (tenant_id, invoice_number, customer_id, employee_id, invoice_date, subtotal, discount, total_amount, cash_paid, network_paid, credit_amount, remaining_credit, status, is_void, created_by)
                    VALUES ($tenantId, '$invoiceNum', $custId, $empId, '$invoiceDate', 0, 0, 0, 0, 0, 0, 0, 'unpaid', 0, $adminUserId)");
        
        $invoiceId = $pdo->lastInsertId();
        
        $subtotal = 0;
        $itemsCount = rand(1, 3);
        $serviceKeys = array_keys($services);
        shuffle($serviceKeys);
        $selectedSvcs = array_slice($serviceKeys, 0, min($itemsCount, count($serviceKeys)));
        
        foreach ($selectedSvcs as $svcKey) {
            $svc = $services[$svcKey];
            $price = $svc['price'] * (1 + rand(0, 20) / 100);
            $total = $price;
            $subtotal += $total;
            
            $pdo->exec("INSERT INTO invoice_items (tenant_id, invoice_id, item_type, item_id, item_name, quantity, unit_price, total_price)
                        VALUES ($tenantId, $invoiceId, 'service', {$svc['id']}, '{$svc['name']}', 1, $price, $total)");
        }
        
        $discount = $subtotal > 500 ? $subtotal * 0.05 : 0;
        $totalAmount = $subtotal - $discount;
        $cashPaid = $totalAmount > 0 ? $totalAmount : 0;
        
        $pdo->exec("UPDATE invoices SET subtotal = $subtotal, discount = $discount, total_amount = $totalAmount, 
                    cash_paid = $cashPaid, network_paid = 0, credit_amount = 0, remaining_credit = 0, status = 'paid'
                    WHERE id = $invoiceId");
        
        $invoiceCount++;
    }
}
echo "Created $invoiceCount invoices.\n";

echo "Creating expenses...\n";
$expenseTypes = [
    ['إيجار مقر العمل', 15000],
    ['رواتب الموظفين', 25000],
    ['كهرباء وماء', 2500],
    ['صيانة المعدات', 3000],
    ['مصاريف التسويق', 5000],
];

$expCount = 0;
foreach ($invoiceMonths as $monthData) {
    foreach ($expenseTypes as $exp) {
        $catId = $categories[array_rand($categories)];
        $amount = $exp[1] * (1 + rand(-10, 10) / 100);
        $expDate = '2025-' . $monthData[0] . '-' . str_pad(rand(1, 28), 2, '0', STR_PAD_LEFT);
        
        $pdo->exec("INSERT INTO expenses (tenant_id, category_id, amount, expense_date, description, paid_by, payment_method, is_void, created_by)
                    VALUES ($tenantId, $catId, $amount, '$expDate', '$exp[0]', $adminUserId, 'cash', 0, $adminUserId)");
        $expCount++;
    }
}
echo "Created $expCount expenses.\n";

echo "Creating purchases...\n";
$purCount = 0;
foreach ($invoiceMonths as $monthData) {
    $purchasesPerMonth = rand(2, 4);
    for ($i = 0; $i < $purchasesPerMonth; $i++) {
        $purNum = 'PUR-2025' . $monthData[0] . str_pad($i + 1, 3, '0', STR_PAD_LEFT);
        $purDate = '2025-' . $monthData[0] . '-' . str_pad(rand(1, 28), 2, '0', STR_PAD_LEFT);
        $suppId = $suppliers[array_rand($suppliers)];
        
        $pdo->exec("INSERT INTO purchases (tenant_id, purchase_number, supplier_id, purchase_date, total_amount, cash_paid, network_paid, remaining_amount, payment_method, is_void, created_by)
                    VALUES ($tenantId, '$purNum', $suppId, '$purDate', 0, 0, 0, 0, 'cash', 0, $adminUserId)");
        
        $purchaseId = $pdo->lastInsertId();
        $totalPurchase = 0;
        
        $productKeys = array_keys($products);
        $purchasedProdsCount = rand(1, min(3, count($productKeys)));
        shuffle($productKeys);
        $selectedProds = array_slice($productKeys, 0, $purchasedProdsCount);
        
        foreach ($selectedProds as $prodKey) {
            $prod = $products[$prodKey];
            $qty = rand(5, 20);
            $unitCost = $prod['avg_cost'] * (1 + rand(-5, 5) / 100);
            $totalCost = round($qty * $unitCost, 2);
            $totalPurchase += $totalCost;
            
            $pdo->exec("INSERT INTO purchase_items (tenant_id, purchase_id, product_id, item_name, quantity, unit_cost, total_cost)
                        VALUES ($tenantId, $purchaseId, {$prod['id']}, '{$prod['name']}', $qty, $unitCost, $totalCost)");
        }
        
        $pdo->exec("UPDATE purchases SET total_amount = $totalPurchase, cash_paid = $totalPurchase, network_paid = 0, remaining_amount = 0 WHERE id = $purchaseId");
        $purCount++;
    }
}
echo "Created $purCount purchases.\n";

echo "Checking journal tables structure...\n";
$journalTableExists = false;
$journalEntryLineIdCol = 'journal_entry_id';
try {
    $chk = $pdo->query("SELECT 1 FROM information_schema.tables WHERE table_name = 'journal_entries' AND table_schema = 'public'");
    $journalTableExists = $chk->fetchColumn() > 0;
} catch (Exception $e) {}

if (!$journalTableExists) {
    echo "Journal tables not found, skipping journal entries.\n";
} else {
    echo "Journal tables exist but skipping due to schema differences.\n";
}

echo "\n=== Verifying seeded data ===\n";

$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE tenant_id = $tenantId");
echo "Users: " . $stmt->fetchColumn() . "\n";

$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM customers WHERE tenant_id = $tenantId");
echo "Customers: " . $stmt->fetchColumn() . "\n";

$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM employees WHERE tenant_id = $tenantId");
echo "Employees: " . $stmt->fetchColumn() . "\n";

$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM services WHERE tenant_id = $tenantId");
echo "Services: " . $stmt->fetchColumn() . "\n";

$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM invoices WHERE tenant_id = $tenantId");
echo "Invoices: " . $stmt->fetchColumn() . "\n";

$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM invoices WHERE tenant_id = $tenantId");
echo "Total Invoice Amount: " . number_format($stmt->fetchColumn(), 2) . "\n";

$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM expenses WHERE tenant_id = $tenantId");
echo "Expenses: " . $stmt->fetchColumn() . "\n";

$stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE tenant_id = $tenantId");
echo "Total Expense Amount: " . number_format($stmt->fetchColumn(), 2) . "\n";

$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM purchases WHERE tenant_id = $tenantId");
echo "Purchases: " . $stmt->fetchColumn() . "\n";

$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM accounts WHERE tenant_id = $tenantId");
echo "Accounts: " . $stmt->fetchColumn() . "\n";

$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM accounting_periods WHERE tenant_id = $tenantId");
echo "Accounting Periods: " . $stmt->fetchColumn() . "\n";

echo "\nDone! Tenant data seeded successfully for annual closing test.\n";
