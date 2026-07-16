<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';

require_permission('employees');

function ar_text(string $value): string
{
    return json_decode('"' . $value . '"') ?? $value;
}

function employees_list_url(array $query = []): string
{
    $params = [];
    foreach (['search', 'salary_type', 'page'] as $key) {
        if (isset($_GET[$key]) && $_GET[$key] !== '') {
            $params[$key] = $_GET[$key];
        }
    }
    foreach ($query as $key => $value) {
        if ($value === null || $value === '') {
            unset($params[$key]);
            continue;
        }
        $params[$key] = $value;
    }

    return 'index.php' . ($params ? '?' . http_build_query($params) : '');
}

function employees_success_redirect(string $message): void
{
    $_SESSION['success_message'] = $message;
    header('Location: ' . employees_list_url());
    exit;
}

$page_title = ar_text('\u0625\u062f\u0627\u0631\u0629 \u0627\u0644\u0645\u0648\u0638\u0641\u064a\u0646');
$success_message = '';
$error_message = '';
$tenantId = current_tenant_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';

    if (in_array($action, ['add', 'edit'], true)) {
        $id = (int) ($_POST['id'] ?? 0);
        $name = clean_input($_POST['name'] ?? '');
        $nationalId = clean_input($_POST['national_id'] ?? '');
        $phone = clean_input($_POST['phone'] ?? '');
        $email = clean_input($_POST['email'] ?? '');
        $salaryType = $_POST['salary_type'] ?? 'fixed';
        $baseSalary = round((float) ($_POST['base_salary'] ?? 0), 2);
        $commissionPercentage = round((float) ($_POST['commission_percentage'] ?? 0), 2);
        $hireDate = $_POST['hire_date'] ?? date('Y-m-d');
        $notes = clean_input($_POST['notes'] ?? '');

        if ($name === '' || $phone === '' || $nationalId === '') {
            $error_message = ar_text('\u0627\u0633\u0645 \u0627\u0644\u0645\u0648\u0638\u0641 \u0648\u0631\u0642\u0645 \u0627\u0644\u0647\u0648\u064a\u0629 \u0648\u0631\u0642\u0645 \u0627\u0644\u062c\u0648\u0627\u0644 \u0645\u0637\u0644\u0648\u0628\u0629.');
        } elseif (!preg_match('/^[0-9A-Za-z\-\/]{6,30}$/', $nationalId)) {
            $error_message = ar_text('\u0631\u0642\u0645 \u0627\u0644\u0647\u0648\u064a\u0629 \u064a\u062c\u0628 \u0623\u0646 \u064a\u0643\u0648\u0646 \u0628\u064a\u0646 6 \u0648 30 \u062e\u0627\u0646\u0629 \u0648\u064a\u062d\u062a\u0648\u064a \u0639\u0644\u0649 \u0623\u0631\u0642\u0627\u0645 \u0623\u0648 \u0623\u062d\u0631\u0641 \u0641\u0642\u0637.');
        } elseif (!in_array($salaryType, ['fixed', 'commission', 'mixed'], true)) {
            $error_message = ar_text('\u0646\u0648\u0639 \u0627\u0644\u0631\u0627\u062a\u0628 \u063a\u064a\u0631 \u0635\u0627\u0644\u062d.');
        } elseif ($baseSalary < 0 || $commissionPercentage < 0 || $commissionPercentage > 100) {
            $error_message = ar_text('\u062a\u062d\u0642\u0642 \u0645\u0646 \u0627\u0644\u0631\u0627\u062a\u0628 \u0627\u0644\u0623\u0633\u0627\u0633\u064a \u0648\u0646\u0633\u0628\u0629 \u0627\u0644\u0639\u0645\u0648\u0644\u0629.');
        } else {
            $beforeEmployee = null;
            if ($action === 'edit') {
                $beforeSql = 'SELECT * FROM employees WHERE id = ?';
                $beforeParams = [$id];
                if (table_has_tenant($pdo, 'employees')) {
                    $beforeSql .= ' AND tenant_id = ?';
                    $beforeParams[] = $tenantId;
                }
                $beforeStmt = $pdo->prepare($beforeSql);
                $beforeStmt->execute($beforeParams);
                $beforeEmployee = $beforeStmt->fetch(PDO::FETCH_ASSOC) ?: null;
            }

            if ($salaryType === 'fixed') {
                $commissionPercentage = 0;
            }
            if ($salaryType === 'commission') {
                $baseSalary = 0;
            }

            try {
                $checkSql = 'SELECT id FROM employees WHERE national_id = ?';
                if (table_has_tenant($pdo, 'employees')) {
                    $checkSql .= ' AND tenant_id = ' . (int) $tenantId;
                }
                $checkParams = [$nationalId];
                if ($action === 'edit') {
                    $checkSql .= ' AND id <> ?';
                    $checkParams[] = $id;
                }
                $checkStmt = $pdo->prepare($checkSql . ' LIMIT 1');
                $checkStmt->execute($checkParams);

                if ($checkStmt->fetch()) {
                    $error_message = ar_text('\u0631\u0642\u0645 \u0627\u0644\u0647\u0648\u064a\u0629 \u0645\u0633\u062a\u062e\u062f\u0645 \u0644\u0645\u0648\u0638\u0641 \u0622\u062e\u0631.');
                } else {
                    if ($action === 'add') {
                        $employeeColumns = ['name', 'national_id', 'phone', 'email', 'salary_type', 'base_salary', 'commission_percentage', 'hire_date', 'notes'];
                        $employeeValues = [$name, $nationalId, $phone, $email ?: null, $salaryType, $baseSalary, $commissionPercentage, $hireDate ?: null, $notes ?: null];
                        if (table_has_tenant($pdo, 'employees')) {
                            array_unshift($employeeColumns, 'tenant_id');
                            array_unshift($employeeValues, $tenantId);
                        }
                        $stmt = $pdo->prepare('INSERT INTO employees (' . implode(', ', $employeeColumns) . ') VALUES (' . implode(', ', array_fill(0, count($employeeColumns), '?')) . ')');
                        $stmt->execute($employeeValues);
                        $employeeId = (int) $pdo->lastInsertId();
                        log_activity($pdo, 'employee_add', ar_text('\u0625\u0636\u0627\u0641\u0629 \u0645\u0648\u0638\u0641: ') . $name, [
                            'module' => 'employees',
                            'entity_type' => 'employee',
                            'entity_id' => $employeeId,
                            'before_data' => null,
                            'after_data' => [
                                'employee_id' => $employeeId,
                                'name' => $name,
                                'national_id' => $nationalId,
                                'phone' => $phone,
                                'salary_type' => $salaryType,
                            ],
                        ]);
                        employees_success_redirect(ar_text('\u062a\u0645\u062a \u0625\u0636\u0627\u0641\u0629 \u0627\u0644\u0645\u0648\u0638\u0641 \u0628\u0646\u062c\u0627\u062d.'));
                    } else {
                        $updateSql = 'UPDATE employees SET name = ?, national_id = ?, phone = ?, email = ?, salary_type = ?, base_salary = ?, commission_percentage = ?, hire_date = ?, notes = ? WHERE id = ?';
                        $updateParams = [$name, $nationalId, $phone, $email ?: null, $salaryType, $baseSalary, $commissionPercentage, $hireDate ?: null, $notes ?: null, $id];
                        if (table_has_tenant($pdo, 'employees')) {
                            $updateSql .= ' AND tenant_id = ?';
                            $updateParams[] = $tenantId;
                        }
                        $stmt = $pdo->prepare($updateSql);
                        $stmt->execute($updateParams);
                        log_activity($pdo, 'employee_edit', ar_text('\u062a\u0639\u062f\u064a\u0644 \u0645\u0648\u0638\u0641: ') . $name, [
                            'module' => 'employees',
                            'entity_type' => 'employee',
                            'entity_id' => $id,
                            'before_data' => $beforeEmployee ? [
                                'employee_id' => (int) ($beforeEmployee['id'] ?? $id),
                                'name' => $beforeEmployee['name'] ?? '',
                                'national_id' => $beforeEmployee['national_id'] ?? '',
                                'phone' => $beforeEmployee['phone'] ?? '',
                                'email' => $beforeEmployee['email'] ?? '',
                                'salary_type' => $beforeEmployee['salary_type'] ?? '',
                                'base_salary' => isset($beforeEmployee['base_salary']) ? (float) $beforeEmployee['base_salary'] : 0,
                                'commission_percentage' => isset($beforeEmployee['commission_percentage']) ? (float) $beforeEmployee['commission_percentage'] : 0,
                                'hire_date' => $beforeEmployee['hire_date'] ?? null,
                                'notes' => $beforeEmployee['notes'] ?? null,
                            ] : null,
                            'after_data' => [
                                'employee_id' => $id,
                                'name' => $name,
                                'national_id' => $nationalId,
                                'phone' => $phone,
                                'salary_type' => $salaryType,
                            ],
                        ]);
                        employees_success_redirect(ar_text('\u062a\u0645 \u062a\u0639\u062f\u064a\u0644 \u0628\u064a\u0627\u0646\u0627\u062a \u0627\u0644\u0645\u0648\u0638\u0641 \u0628\u0646\u062c\u0627\u062d.'));
                    }
                }
            } catch (PDOException $e) {
                $error_message = ar_text('\u062a\u0639\u0630\u0631 \u062d\u0641\u0638 \u0628\u064a\u0627\u0646\u0627\u062a \u0627\u0644\u0645\u0648\u0638\u0641: ') . $e->getMessage();
            }
        }
    }

    if ($action === 'delete') {
        try {
            $id = (int) ($_POST['id'] ?? 0);
            $usageSql = 'SELECT (SELECT COUNT(*) FROM invoices WHERE employee_id = ?';
            if (table_has_tenant($pdo, 'invoices')) {
                $usageSql .= ' AND tenant_id = ' . (int) $tenantId;
            }
            $usageSql .= ') AS invoices_count, (SELECT COUNT(*) FROM employee_commissions WHERE employee_id = ?';
            if (table_has_tenant($pdo, 'employee_commissions')) {
                $usageSql .= ' AND tenant_id = ' . (int) $tenantId;
            }
            $usageSql .= ') AS commissions_count';
            $usageStmt = $pdo->prepare($usageSql);
            $usageStmt->execute([$id, $id]);
            $usage = $usageStmt->fetch() ?: ['invoices_count' => 0, 'commissions_count' => 0];

            if ((int) $usage['invoices_count'] === 0 && (int) $usage['commissions_count'] === 0) {
                $deleteSql = 'DELETE FROM employees WHERE id = ?';
                $deleteParams = [$id];
                if (table_has_tenant($pdo, 'employees')) {
                    $deleteSql .= ' AND tenant_id = ?';
                    $deleteParams[] = $tenantId;
                }
                $stmt = $pdo->prepare($deleteSql);
                $stmt->execute($deleteParams);
                log_activity($pdo, 'employee_delete', ar_text('\u062d\u0630\u0641 \u0645\u0648\u0638\u0641 \u0631\u0642\u0645: ') . $id, [
                    'module' => 'employees',
                    'entity_type' => 'employee',
                    'entity_id' => $id,
                    'reason' => 'delete_employee',
                    'before_data' => $usage ? [
                        'employee_id' => $id,
                        'invoices_count' => (int) ($usage['invoices_count'] ?? 0),
                        'commissions_count' => (int) ($usage['commissions_count'] ?? 0),
                    ] : null,
                    'after_data' => [
                        'employee_id' => $id,
                        'deleted' => true,
                    ],
                ]);
                employees_success_redirect(ar_text('\u062a\u0645 \u062d\u0630\u0641 \u0627\u0644\u0645\u0648\u0638\u0641 \u0646\u0647\u0627\u0626\u064a\u064b\u0627.'));
            } else {
                $archiveSql = 'UPDATE employees SET is_active = 0 WHERE id = ?';
                $archiveParams = [$id];
                if (table_has_tenant($pdo, 'employees')) {
                    $archiveSql .= ' AND tenant_id = ?';
                    $archiveParams[] = $tenantId;
                }
                $stmt = $pdo->prepare($archiveSql);
                $stmt->execute($archiveParams);
                log_activity($pdo, 'employee_archive', ar_text('\u0623\u0631\u0634\u0641\u0629 \u0645\u0648\u0638\u0641 \u0631\u0642\u0645: ') . $id, [
                    'module' => 'employees',
                    'entity_type' => 'employee',
                    'entity_id' => $id,
                    'before_data' => [
                        'employee_id' => $id,
                        'was_active' => 1,
                    ],
                    'after_data' => [
                        'employee_id' => $id,
                        'is_active' => 0,
                    ],
                ]);
                employees_success_redirect(ar_text('\u062a\u0645 \u0623\u0631\u0634\u0641\u0629 \u0627\u0644\u0645\u0648\u0638\u0641 \u0644\u0623\u0646 \u0644\u0647 \u062d\u0631\u0643\u0627\u062a \u0633\u0627\u0628\u0642\u0629.'));
            }
        } catch (PDOException $e) {
            $error_message = ar_text('\u062a\u0639\u0630\u0631 \u062d\u0630\u0641 \u0627\u0644\u0645\u0648\u0638\u0641: ') . $e->getMessage();
        }
    }

    if ($action === 'advance') {
        try {
            $result = record_employee_advance_transaction($pdo, [
                'employee_id' => (int) ($_POST['employee_id'] ?? 0),
                'amount' => (float) ($_POST['advance_amount'] ?? 0),
                'advance_date' => $_POST['advance_date'] ?? date('Y-m-d'),
                'payment_method' => $_POST['payment_method'] ?? 'cash',
                'notes' => clean_input($_POST['advance_notes'] ?? ''),
                'paid_by' => (int) $_SESSION['user_id'],
                'created_by' => (int) $_SESSION['user_id'],
            ]);
            log_activity($pdo, 'employee_advance_add', ar_text('\u0625\u0636\u0627\u0641\u0629 \u0633\u0644\u0641\u0629 \u0644\u0644\u0645\u0648\u0638\u0641: ') . $result['employee_name'], [
                'module' => 'employees',
                'entity_type' => 'employee_advance',
                'entity_id' => $result['advance_id'],
                'before_data' => null,
                'after_data' => $result,
            ]);
            employees_success_redirect(ar_text('\u062a\u0645 \u062a\u0633\u062c\u064a\u0644 \u0633\u0644\u0641\u0629 \u0627\u0644\u0645\u0648\u0638\u0641 \u0628\u0646\u062c\u0627\u062d.') . ' #' . htmlspecialchars($result['advance_number']));
        } catch (Throwable $e) {
            $error_message = $e->getMessage();
        }
    }
}

$search = trim((string) ($_GET['search'] ?? ''));
$salaryTypeFilter = trim((string) ($_GET['salary_type'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;
$editEmployee = null;
$whereClauses = ['e.is_active = 1'];
$params = [];
if (table_has_tenant($pdo, 'employees')) {
    $whereClauses[] = 'e.tenant_id = ?';
    $params[] = $tenantId;
}
$hasAdvancesTable = table_exists($pdo, 'employee_advances');
$hasSalaryPaymentsTable = table_exists($pdo, 'employee_salary_payments');

if ($search !== '') {
    $whereClauses[] = '(e.name LIKE ? OR e.national_id LIKE ? OR e.phone LIKE ? OR e.email LIKE ?)';
    $searchLike = '%' . $search . '%';
    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchLike;
}

if ($salaryTypeFilter !== '') {
    $whereClauses[] = 'e.salary_type = ?';
    $params[] = $salaryTypeFilter;
}

$whereSql = implode(' AND ', $whereClauses);

try {
    if (!empty($_GET['edit'])) {
        $editSql = 'SELECT * FROM employees WHERE id = ?';
        $editParams = [(int) $_GET['edit']];
        if (table_has_tenant($pdo, 'employees')) {
            $editSql .= ' AND tenant_id = ?';
            $editParams[] = $tenantId;
        }
        $stmt = $pdo->prepare($editSql);
        $stmt->execute($editParams);
        $editEmployee = $stmt->fetch();
    }

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM employees e WHERE {$whereSql}");
    $countStmt->execute($params);
    $totalRecords = (int) $countStmt->fetchColumn();

    $advancesSql = $hasAdvancesTable ? "(SELECT COALESCE(SUM(a.amount - a.settled_amount),0) FROM employee_advances a WHERE a.employee_id = e.id AND COALESCE(a.is_void,0)=0" . (table_has_tenant($pdo, 'employee_advances') ? ' AND a.tenant_id = ' . (int) $tenantId : '') . ")" : "0";
    $salaryPaymentsSql = $hasSalaryPaymentsTable ? "(SELECT COUNT(*) FROM employee_salary_payments sp WHERE sp.employee_id = e.id AND COALESCE(sp.is_void,0)=0" . (table_has_tenant($pdo, 'employee_salary_payments') ? ' AND sp.tenant_id = ' . (int) $tenantId : '') . ")" : "0";
    $invoicesCountSql = "(SELECT COUNT(*) FROM invoices i WHERE i.employee_id = e.id AND COALESCE(i.is_void,0)=0" . (table_has_tenant($pdo, 'invoices') ? ' AND i.tenant_id = ' . (int) $tenantId : '') . ")";
    $commissionSql = "(SELECT COALESCE(SUM(ec.amount),0) FROM employee_commissions ec WHERE ec.employee_id = e.id AND COALESCE(ec.is_void,0)=0" . (table_has_tenant($pdo, 'employee_commissions') ? ' AND ec.tenant_id = ' . (int) $tenantId : '') . ")";
    $stmt = $pdo->prepare("SELECT e.*, {$invoicesCountSql} AS invoices_count, {$commissionSql} AS total_commission, {$advancesSql} AS open_advances, {$salaryPaymentsSql} AS payroll_count FROM employees e WHERE {$whereSql} ORDER BY e.created_at DESC LIMIT {$perPage} OFFSET {$offset}");
    $stmt->execute($params);
    $employees = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = ar_text('\u062a\u0639\u0630\u0631 \u062a\u062d\u0645\u064a\u0644 \u0627\u0644\u0645\u0648\u0638\u0641\u064a\u0646: ') . $e->getMessage();
    $employees = [];
    $totalRecords = 0;
}

include '../../includes/header.php';
?>
<div class="container-fluid">
    <div class="card mb-4"><div class="card-body"><form method="GET" class="row g-3"><div class="col-md-4"><input type="text" class="form-control" name="search" placeholder="<?= ar_text('\u0628\u062d\u062b \u0628\u0627\u0644\u0627\u0633\u0645 \u0623\u0648 \u0627\u0644\u0647\u0648\u064a\u0629 \u0623\u0648 \u0627\u0644\u062c\u0648\u0627\u0644 \u0623\u0648 \u0627\u0644\u0628\u0631\u064a\u062f') ?>" value="<?= htmlspecialchars($search) ?>"></div><div class="col-md-3"><select class="form-select" name="salary_type"><option value=""><?= ar_text('\u0643\u0644 \u0623\u0646\u0648\u0627\u0639 \u0627\u0644\u0631\u0648\u0627\u062a\u0628') ?></option><option value="fixed" <?= $salaryTypeFilter === 'fixed' ? 'selected' : '' ?>><?= ar_text('\u0631\u0627\u062a\u0628 \u062b\u0627\u0628\u062a') ?></option><option value="commission" <?= $salaryTypeFilter === 'commission' ? 'selected' : '' ?>><?= ar_text('\u0639\u0645\u0648\u0644\u0629 \u0641\u0642\u0637') ?></option><option value="mixed" <?= $salaryTypeFilter === 'mixed' ? 'selected' : '' ?>><?= ar_text('\u0645\u062e\u062a\u0644\u0637') ?></option></select></div><div class="col-md-2"><button type="submit" class="btn btn-outline-primary w-100"><?= ar_text('\u0628\u062d\u062b') ?></button></div><div class="col-md-3 text-end d-flex gap-2 justify-content-end flex-wrap"><a href="payroll_report.php" class="btn btn-outline-dark"><?= ar_text('\u062a\u0642\u0627\u0631\u064a\u0631 \u0627\u0644\u0631\u0648\u0627\u062a\u0628') ?></a><a href="payroll.php" class="btn btn-outline-success"><?= ar_text('\u0635\u0631\u0641 \u0627\u0644\u0631\u0648\u0627\u062a\u0628') ?></a><button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#employeeModal" onclick="clearForm()"><?= ar_text('\u0625\u0636\u0627\u0641\u0629 \u0645\u0648\u0638\u0641') ?></button></div></form></div></div>
    <div class="card"><div class="card-header"><?= ar_text('\u0642\u0627\u0626\u0645\u0629 \u0627\u0644\u0645\u0648\u0638\u0641\u064a\u0646') ?> (<?= $totalRecords ?>)</div><div class="card-body"><?php if ($employees): ?><div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>#</th><th><?= ar_text('\u0627\u0644\u0645\u0648\u0638\u0641') ?></th><th><?= ar_text('\u0631\u0642\u0645 \u0627\u0644\u0647\u0648\u064a\u0629') ?></th><th><?= ar_text('\u0627\u0644\u062c\u0648\u0627\u0644') ?></th><th><?= ar_text('\u0646\u0648\u0639 \u0627\u0644\u0631\u0627\u062a\u0628') ?></th><th><?= ar_text('\u0627\u0644\u0631\u0627\u062a\u0628 \u0627\u0644\u0623\u0633\u0627\u0633\u064a') ?></th><th><?= ar_text('\u0625\u062c\u0645\u0627\u0644\u064a \u0627\u0644\u0639\u0645\u0648\u0644\u0627\u062a') ?></th><th><?= ar_text('\u0627\u0644\u0633\u0644\u0641 \u0627\u0644\u0645\u062a\u0628\u0642\u064a\u0629') ?></th><th><?= ar_text('\u0627\u0644\u0631\u0648\u0627\u062a\u0628 \u0627\u0644\u0645\u0635\u0631\u0648\u0641\u0629') ?></th><th><?= ar_text('\u062a\u0627\u0631\u064a\u062e \u0627\u0644\u062a\u0639\u064a\u064a\u0646') ?></th><th><?= ar_text('\u0627\u0644\u0639\u0645\u0644\u064a\u0627\u062a') ?></th></tr></thead><tbody><?php $counter = $offset + 1; foreach ($employees as $employee): ?><tr><td><?= $counter++ ?></td><td><strong><?= htmlspecialchars($employee['name']) ?></strong><?php if (!empty($employee['email'])): ?><div class="text-muted small"><?= htmlspecialchars($employee['email']) ?></div><?php endif; ?></td><td><span class="badge bg-light text-dark border"><?= htmlspecialchars($employee['national_id'] ?? '-') ?></span></td><td><?= htmlspecialchars($employee['phone']) ?></td><td><?php if ($employee['salary_type'] === 'fixed'): ?><span class="badge bg-primary"><?= ar_text('\u062b\u0627\u0628\u062a') ?></span><?php elseif ($employee['salary_type'] === 'commission'): ?><span class="badge bg-success"><?= ar_text('\u0639\u0645\u0648\u0644\u0629') ?></span><?php else: ?><span class="badge bg-info text-dark"><?= ar_text('\u0645\u062e\u062a\u0644\u0637') ?></span><?php endif; ?><div class="small text-muted mt-1"><?= number_format((float) $employee['commission_percentage'], 2) ?>%</div></td><td><?= format_amount((float) $employee['base_salary']) ?><div class="small text-muted"><?= ar_text('\u0639\u062f\u062f \u0627\u0644\u0641\u0648\u0627\u062a\u064a\u0631') ?>: <?= (int) $employee['invoices_count'] ?></div></td><td class="text-success fw-bold"><?= format_amount((float) $employee['total_commission']) ?></td><td class="<?= (float) $employee['open_advances'] > 0 ? 'text-danger fw-bold' : 'text-muted' ?>"><?= format_amount((float) $employee['open_advances']) ?></td><td><span class="badge bg-secondary"><?= (int) $employee['payroll_count'] ?></span></td><td><?= htmlspecialchars($employee['hire_date'] ?: '-') ?></td><td class="d-flex gap-2 flex-wrap"><button type="button" class="btn btn-sm btn-outline-success js-open-advance-modal" data-bs-toggle="modal" data-bs-target="#advanceModal" data-employee-id="<?= (int) $employee['id'] ?>" data-employee-name="<?= htmlspecialchars($employee['name'], ENT_QUOTES) ?>"><?= ar_text('\u0633\u0644\u0641\u0629') ?></button><a class="btn btn-sm btn-outline-primary" href="index.php?edit=<?= (int) $employee['id'] ?>"><?= ar_text('\u062a\u0639\u062f\u064a\u0644') ?></a><a class="btn btn-sm btn-outline-dark" href="payroll.php?employee_id=<?= (int) $employee['id'] ?>"><?= ar_text('\u0627\u0644\u0631\u0648\u0627\u062a\u0628') ?></a><form method="POST" onsubmit="return confirm('<?= ar_text('\u0647\u0644 \u062a\u0631\u064a\u062f \u062d\u0630\u0641 \u0647\u0630\u0627 \u0627\u0644\u0645\u0648\u0638\u0641\u061f \u0625\u0630\u0627 \u0643\u0627\u0646 \u0644\u0647 \u0641\u0648\u0627\u062a\u064a\u0631 \u0623\u0648 \u0639\u0645\u0648\u0644\u0627\u062a \u0633\u0627\u0628\u0642\u0629 \u0641\u0633\u064a\u062a\u0645 \u0623\u0631\u0634\u0641\u062a\u0647 \u0628\u062f\u0644 \u062d\u0630\u0641\u0647 \u0646\u0647\u0627\u0626\u064a\u064b\u0627.') ?>');"><?= csrf_input() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $employee['id'] ?>"><button type="submit" class="btn btn-sm btn-outline-danger"><?= ar_text('\u062d\u0630\u0641') ?></button></form></td></tr><?php endforeach; ?></tbody></table></div><?= paginate($totalRecords, $perPage, $page, 'index.php?search=' . urlencode($search) . '&salary_type=' . urlencode($salaryTypeFilter)) ?><?php else: ?><div class="text-center text-muted py-5"><?= ar_text('\u0644\u0627 \u062a\u0648\u062c\u062f \u0628\u064a\u0627\u0646\u0627\u062a \u0645\u0648\u0638\u0641\u064a\u0646 \u0644\u0644\u0639\u0631\u0636.') ?></div><?php endif; ?></div></div>
</div>
<div class="modal fade" id="employeeModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><form method="POST"><?= csrf_input() ?><input type="hidden" name="action" id="formAction" value="add"><input type="hidden" name="id" id="employeeId" value=""><div class="modal-header"><h5 class="modal-title" id="modalTitle"><?= ar_text('\u0625\u0636\u0627\u0641\u0629 \u0645\u0648\u0638\u0641 \u062c\u062f\u064a\u062f') ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row"><div class="col-md-6 mb-3"><label class="form-label"><?= ar_text('\u0627\u0633\u0645 \u0627\u0644\u0645\u0648\u0638\u0641') ?></label><input type="text" class="form-control" name="name" id="employeeName" required></div><div class="col-md-6 mb-3"><label class="form-label"><?= ar_text('\u0631\u0642\u0645 \u0627\u0644\u0647\u0648\u064a\u0629') ?></label><input type="text" class="form-control" name="national_id" id="employeeNationalId" required></div><div class="col-md-6 mb-3"><label class="form-label"><?= ar_text('\u0631\u0642\u0645 \u0627\u0644\u062c\u0648\u0627\u0644') ?></label><input type="text" class="form-control" name="phone" id="employeePhone" required></div><div class="col-md-6 mb-3"><label class="form-label"><?= ar_text('\u0627\u0644\u0628\u0631\u064a\u062f \u0627\u0644\u0625\u0644\u0643\u062a\u0631\u0648\u0646\u064a') ?></label><input type="email" class="form-control" name="email" id="employeeEmail"></div><div class="col-md-6 mb-3"><label class="form-label"><?= ar_text('\u062a\u0627\u0631\u064a\u062e \u0627\u0644\u062a\u0639\u064a\u064a\u0646') ?></label><input type="date" class="form-control" name="hire_date" id="hireDate" value="<?= date('Y-m-d') ?>"></div><div class="col-md-6 mb-3"><label class="form-label"><?= ar_text('\u0646\u0648\u0639 \u0627\u0644\u0631\u0627\u062a\u0628') ?></label><select class="form-select" name="salary_type" id="salaryType" onchange="toggleSalaryFields()" required><option value="fixed"><?= ar_text('\u0631\u0627\u062a\u0628 \u062b\u0627\u0628\u062a') ?></option><option value="commission"><?= ar_text('\u0639\u0645\u0648\u0644\u0629 \u0641\u0642\u0637') ?></option><option value="mixed"><?= ar_text('\u0645\u062e\u062a\u0644\u0637') ?></option></select></div><div class="col-md-6 mb-3" id="baseSalaryGroup"><label class="form-label"><?= ar_text('\u0627\u0644\u0631\u0627\u062a\u0628 \u0627\u0644\u0623\u0633\u0627\u0633\u064a') ?></label><input type="number" class="form-control" name="base_salary" id="baseSalary" value="0" step="0.01" min="0"></div><div class="col-md-6 mb-3" id="commissionGroup"><label class="form-label"><?= ar_text('\u0646\u0633\u0628\u0629 \u0627\u0644\u0639\u0645\u0648\u0644\u0629 %') ?></label><input type="number" class="form-control" name="commission_percentage" id="commissionPercentage" value="0" step="0.01" min="0" max="100"></div><div class="col-md-12 mb-3"><label class="form-label"><?= ar_text('\u0645\u0644\u0627\u062d\u0638\u0627\u062a') ?></label><textarea class="form-control" name="notes" id="employeeNotes" rows="3"></textarea></div></div></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= ar_text('\u0625\u0644\u063a\u0627\u0621') ?></button><button type="submit" class="btn btn-primary"><?= ar_text('\u062d\u0641\u0638') ?></button></div></form></div></div></div>
<div class="modal fade" id="advanceModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="POST" id="advanceForm"><?= csrf_input() ?><input type="hidden" name="action" value="advance"><input type="hidden" name="employee_id" id="advanceEmployeeId" value=""><div class="modal-header"><h5 class="modal-title"><?= ar_text('\u062a\u0633\u062c\u064a\u0644 \u0633\u0644\u0641\u0629 \u0645\u0648\u0638\u0641') ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="mb-3"><label class="form-label"><?= ar_text('\u0627\u0633\u0645 \u0627\u0644\u0645\u0648\u0638\u0641') ?></label><input type="text" class="form-control" id="advanceEmployeeNameField" value="" readonly></div><div class="alert alert-light border mb-3"><strong id="advanceEmployeeName">-</strong><div class="small text-muted mt-1"><?= ar_text('\u0633\u064a\u062a\u0645 \u062e\u0635\u0645 \u0627\u0644\u0633\u0644\u0641\u0629 \u062a\u0644\u0642\u0627\u0626\u064a\u064b\u0627 \u0639\u0646\u062f \u0635\u0631\u0641 \u0631\u0627\u062a\u0628 \u0627\u0644\u0634\u0647\u0631.') ?></div></div><div class="mb-3"><label class="form-label"><?= ar_text('\u0645\u0628\u0644\u063a \u0627\u0644\u0633\u0644\u0641\u0629') ?></label><input type="number" class="form-control" name="advance_amount" id="advanceAmount" step="0.01" min="0.01" required></div><div class="mb-3"><label class="form-label"><?= ar_text('\u0627\u0644\u062a\u0627\u0631\u064a\u062e') ?></label><input type="date" class="form-control" name="advance_date" id="advanceDate" value="<?= date('Y-m-d') ?>" required></div><div class="mb-3"><label class="form-label"><?= ar_text('\u0637\u0631\u064a\u0642\u0629 \u0627\u0644\u062f\u0641\u0639') ?></label><select class="form-select" name="payment_method"><option value="cash"><?= ar_text('\u0643\u0627\u0634') ?></option><option value="network"><?= ar_text('\u0634\u0628\u0643\u0629') ?></option></select></div><div class="mb-3"><label class="form-label"><?= ar_text('\u0645\u0644\u0627\u062d\u0638\u0627\u062a') ?></label><textarea class="form-control" name="advance_notes" id="advanceNotes" rows="3"></textarea></div></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= ar_text('\u0625\u0644\u063a\u0627\u0621') ?></button><button type="submit" class="btn btn-success"><?= ar_text('\u062d\u0641\u0638 \u0627\u0644\u0633\u0644\u0641\u0629') ?></button></div></form></div></div></div>
<script>
function setAdvanceEmployee(id, name) {
    document.getElementById('advanceEmployeeId').value = id || '';
    document.getElementById('advanceEmployeeName').textContent = name || '-';
    document.getElementById('advanceEmployeeNameField').value = name || '';
    document.getElementById('advanceAmount').value = '';
    document.getElementById('advanceDate').value = '<?= date('Y-m-d') ?>';
    document.getElementById('advanceNotes').value = '';
}
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.js-open-advance-modal').forEach(function (button) {
        button.addEventListener('click', function () {
            setAdvanceEmployee(this.dataset.employeeId, this.dataset.employeeName);
        });
    });
    const advanceForm = document.getElementById('advanceForm');
    if (advanceForm) {
        advanceForm.addEventListener('submit', function (event) {
            if (!document.getElementById('advanceEmployeeId').value) {
                event.preventDefault();
                alert('<?= ar_text('\u0644\u0645 \u064a\u062a\u0645 \u062a\u062d\u062f\u064a\u062f \u0627\u0644\u0645\u0648\u0638\u0641. \u0627\u0631\u062c\u0639 \u0648\u0627\u0636\u063a\u0637 \u0632\u0631 \u0633\u0644\u0641\u0629 \u0623\u0645\u0627\u0645 \u0627\u0644\u0645\u0648\u0638\u0641 \u0627\u0644\u0645\u0637\u0644\u0648\u0628.') ?>');
            }
        });
    }
});
function clearForm() {
    document.getElementById('formAction').value = 'add';
    document.getElementById('employeeId').value = '';
    document.getElementById('modalTitle').textContent = <?= json_encode(json_decode('"\u0625\u0636\u0627\u0641\u0629 \u0645\u0648\u0638\u0641 \u062c\u062f\u064a\u062f"')) ?>;
    document.getElementById('employeeName').value = '';
    document.getElementById('employeeNationalId').value = '';
    document.getElementById('employeePhone').value = '';
    document.getElementById('employeeEmail').value = '';
    document.getElementById('salaryType').value = 'fixed';
    document.getElementById('baseSalary').value = '0';
    document.getElementById('commissionPercentage').value = '0';
    document.getElementById('hireDate').value = '<?= date('Y-m-d') ?>';
    document.getElementById('employeeNotes').value = '';
    toggleSalaryFields();
}
function toggleSalaryFields() {
    const salaryType = document.getElementById('salaryType').value;
    document.getElementById('baseSalaryGroup').style.display = salaryType === 'commission' ? 'none' : 'block';
    document.getElementById('commissionGroup').style.display = salaryType === 'fixed' ? 'none' : 'block';
}
<?php if ($editEmployee): ?>
document.getElementById('formAction').value = 'edit';
document.getElementById('employeeId').value = '<?= (int) $editEmployee['id'] ?>';
document.getElementById('modalTitle').textContent = <?= json_encode(json_decode('"\u062a\u0639\u062f\u064a\u0644 \u0628\u064a\u0627\u0646\u0627\u062a \u0627\u0644\u0645\u0648\u0638\u0641"')) ?>;
document.getElementById('employeeName').value = <?= json_encode($editEmployee['name']) ?>;
document.getElementById('employeeNationalId').value = <?= json_encode($editEmployee['national_id'] ?? '') ?>;
document.getElementById('employeePhone').value = <?= json_encode($editEmployee['phone']) ?>;
document.getElementById('employeeEmail').value = <?= json_encode($editEmployee['email'] ?? '') ?>;
document.getElementById('salaryType').value = <?= json_encode($editEmployee['salary_type']) ?>;
document.getElementById('baseSalary').value = <?= json_encode((string) $editEmployee['base_salary']) ?>;
document.getElementById('commissionPercentage').value = <?= json_encode((string) $editEmployee['commission_percentage']) ?>;
document.getElementById('hireDate').value = <?= json_encode($editEmployee['hire_date']) ?>;
document.getElementById('employeeNotes').value = <?= json_encode($editEmployee['notes'] ?? '') ?>;
toggleSalaryFields();
new bootstrap.Modal(document.getElementById('employeeModal')).show();
<?php else: ?>
toggleSalaryFields();
<?php endif; ?>
</script>
<?php include '../../includes/footer.php'; ?>
