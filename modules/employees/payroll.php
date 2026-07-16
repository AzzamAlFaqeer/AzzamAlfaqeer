<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';

require_permission('employees');

$page_title = 'الرواتب';
$success_message = '';
$error_message = '';
$month = trim((string) ($_GET['month'] ?? date('Y-m')));
$selectedEmployeeId = (int) ($_GET['employee_id'] ?? 0);
$tenantId = current_tenant_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'pay_salary') {
            $result = record_employee_salary_payment($pdo, [
                'employee_id' => (int) ($_POST['employee_id'] ?? 0),
                'month' => trim((string) ($_POST['month'] ?? $month)),
                'gross_amount_override' => $_POST['gross_amount_override'] ?? null,
                'actual_paid_amount' => $_POST['actual_paid_amount'] ?? null,
                'payment_method' => $_POST['payment_method'] ?? 'cash',
                'notes' => clean_input($_POST['notes'] ?? ''),
                'paid_by' => (int) ($_SESSION['user_id'] ?? 0),
                'created_by' => (int) ($_SESSION['user_id'] ?? 0),
            ]);

            $success_message = 'تم صرف الراتب بنجاح: ' . $result['payroll_number'];
            log_activity($pdo, 'employee_salary_pay', 'Employee salary payment: ' . $result['employee_name'] . ' - ' . $result['payroll_number'], [
                'module' => 'employees',
                'entity_type' => 'employee_salary_payment',
                'entity_id' => $result['salary_payment_id'],
                'before_data' => [
                    'employee_id' => (int) $_POST['employee_id'],
                    'month' => trim((string) ($_POST['month'] ?? $month)),
                    'payment_method' => (string) ($_POST['payment_method'] ?? 'cash'),
                ],
                'after_data' => $result,
            ]);
        } elseif ($action === 'reverse_salary') {
            $reason = trim((string) ($_POST['reason'] ?? 'عكس راتب من شاشة الرواتب'));
            $result = reverse_employee_salary_payment(
                $pdo,
                (int) ($_POST['salary_payment_id'] ?? 0),
                $reason,
                (int) ($_SESSION['user_id'] ?? 0)
            );

            $success_message = 'تم عكس الراتب بنجاح: ' . $result['payroll_number'];
            log_activity($pdo, 'employee_salary_reverse', 'Employee salary reversed: ' . $result['employee_name'] . ' - ' . $result['payroll_number'], [
                'module' => 'employees',
                'entity_type' => 'employee_salary_payment',
                'entity_id' => $result['salary_payment_id'],
                'reason' => $reason,
                'before_data' => [
                    'salary_payment_id' => (int) ($_POST['salary_payment_id'] ?? 0),
                    'reason' => $reason,
                ],
                'after_data' => [
                    'salary_payment_id' => $result['salary_payment_id'],
                    'is_void' => 1,
                ],
            ]);
        }

        $month = trim((string) ($_POST['month'] ?? $month));
        $selectedEmployeeId = (int) ($_POST['selected_employee_id'] ?? $selectedEmployeeId);
    } catch (Throwable $e) {
        $error_message = $e->getMessage();
    }
}

$employees = [];
$payrollRows = [];
$paymentHistory = [];
$totals = ['gross' => 0.0, 'advances' => 0.0, 'net' => 0.0, 'paid' => 0, 'unpaid' => 0];

try {
    if (!table_exists($pdo, 'employee_salary_payments') || !table_exists($pdo, 'employee_advances')) {
        throw new RuntimeException('جداول الرواتب أو السلف غير متوفرة في قاعدة البيانات.');
    }

    $employeeSql = 'SELECT id, name, salary_type, commission_percentage FROM employees WHERE is_active = 1';
    if (table_has_tenant($pdo, 'employees')) {
        $employeeSql .= ' AND tenant_id = ' . (int) $tenantId;
    }
    $employeeSql .= ' ORDER BY name';
    $employees = $pdo->query($employeeSql)->fetchAll();

    foreach ($employees as $employee) {
        $row = calculate_employee_payroll($pdo, (int) $employee['id'], $month);
        if ($selectedEmployeeId > 0 && (int) $employee['id'] !== $selectedEmployeeId) {
            continue;
        }
        $payrollRows[] = $row;
        $totals['gross'] += (float) $row['gross_amount'];
        $totals['advances'] += (float) $row['advances_deducted'];
        $totals['net'] += (float) $row['net_amount'];
        $row['is_paid'] ? $totals['paid']++ : $totals['unpaid']++;
    }

    $actualPaidExpr = column_exists($pdo, 'employee_salary_payments', 'actual_paid_amount') ? 'sp.actual_paid_amount' : 'sp.net_amount';
    $remainingExpr = column_exists($pdo, 'employee_salary_payments', 'remaining_amount') ? 'sp.remaining_amount' : '0';

    $historySql = "SELECT sp.*, {$actualPaidExpr} AS actual_paid_amount, {$remainingExpr} AS remaining_amount, e.name AS employee_name, u.full_name AS paid_by_name
                   FROM employee_salary_payments sp
                   INNER JOIN employees e ON e.id = sp.employee_id
                   LEFT JOIN users u ON u.id = sp.paid_by
                   WHERE COALESCE(sp.is_void,0)=0 AND sp.payroll_month = ?";
    if (table_has_tenant($pdo, 'employee_salary_payments')) {
        $historySql .= ' AND sp.tenant_id = ' . (int) $tenantId;
    }
    if ($selectedEmployeeId > 0) {
        $historySql .= ' AND sp.employee_id = ' . (int) $selectedEmployeeId;
    }
    $historySql .= ' ORDER BY sp.created_at DESC, sp.id DESC';
    $historyStmt = $pdo->prepare($historySql);
    $historyStmt->execute([$month]);
    $paymentHistory = $historyStmt->fetchAll();
} catch (Throwable $e) {
    $error_message = $e->getMessage();
}

include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">الشهر</label>
                    <input type="month" class="form-control" name="month" id="payrollFilterMonth" value="<?= htmlspecialchars($month) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">الموظف</label>
                    <select class="form-select" name="employee_id" id="payrollFilterEmployee">
                        <option value="">كل الموظفين</option>
                        <?php foreach ($employees as $employee): ?>
                            <option value="<?= (int) $employee['id'] ?>" <?= $selectedEmployeeId === (int) $employee['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($employee['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary flex-fill">تحديث</button>
                    <button type="button" class="btn btn-primary flex-fill" data-bs-toggle="modal" data-bs-target="#payrollModal" onclick='openPayrollModal({
                        employee_id: 0,
                        employee_name: "سداد راتب",
                        month: <?= json_encode($month) ?>,
                        gross_amount: 0,
                        advances_deducted: 0,
                        net_amount: 0,
                        actual_paid_amount: 0,
                        open_advances: 0
                    })'>صرف راتب</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card h-100"><div class="card-body text-center"><div class="text-muted mb-2">إجمالي الأجور</div><div class="h4 mb-0"><?= format_amount((float) $totals['gross']) ?></div></div></div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card h-100"><div class="card-body text-center"><div class="text-muted mb-2">إجمالي السلف</div><div class="h4 mb-0 text-danger"><?= format_amount((float) $totals['advances']) ?></div></div></div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card h-100"><div class="card-body text-center"><div class="text-muted mb-2">إجمالي الصافي</div><div class="h4 mb-0 text-success"><?= format_amount((float) $totals['net']) ?></div></div></div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card h-100"><div class="card-body text-center"><div class="text-muted mb-2">مدفوع / غير مدفوع</div><div class="h4 mb-0"><?= (int) $totals['paid'] ?> / <?= (int) $totals['unpaid'] ?></div></div></div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>كشف رواتب الموظفين</span>
            <span class="small text-muted">الشهر: <?= htmlspecialchars($month) ?></span>
        </div>
        <div class="card-body">
            <?php if ($payrollRows): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>الموظف</th>
                                <th>نوع الراتب</th>
                                <th>الإجمالي</th>
                                <th>السلف</th>
                                <th>الصافي</th>
                                <th>الحالة</th>
                                <th>الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payrollRows as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['employee']['name']) ?></td>
                                    <td><?= htmlspecialchars(get_status_name((string) $row['employee']['salary_type'])) ?></td>
                                    <td class="fw-bold"><?= format_amount((float) $row['gross_amount']) ?></td>
                                    <td class="text-danger fw-bold"><?= format_amount((float) $row['advances_deducted']) ?></td>
                                    <td class="text-success fw-bold"><?= format_amount((float) $row['net_amount']) ?></td>
                                    <td>
                                        <?php if (!empty($row['is_paid'])): ?>
                                            <span class="badge bg-success">مدفوع</span>
                                            <div class="small text-muted mt-1"><?= htmlspecialchars($row['paid_info']['payroll_number'] ?? '-') ?></div>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">غير مدفوع</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($row['is_paid']) && !empty($row['paid_info']['id'])): ?>
                                            <form method="POST" onsubmit="return confirm('هل تريد عكس هذا الراتب؟');" class="d-inline">
                                                <?= csrf_input() ?>
                                                <input type="hidden" name="action" value="reverse_salary">
                                                <input type="hidden" name="salary_payment_id" value="<?= (int) $row['paid_info']['id'] ?>">
                                                <input type="hidden" name="reason" value="عكس راتب من شاشة الرواتب">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">عكس</button>
                                            </form>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#payrollModal" onclick='openPayrollModal(<?= json_encode([
                                                'employee_id' => (int) $row['employee']['id'],
                                                'employee_name' => $row['employee']['name'],
                                                'month' => $month,
                                                'gross_amount' => (float) $row['gross_amount'],
                                                'advances_deducted' => (float) $row['advances_deducted'],
                                                'net_amount' => (float) $row['net_amount'],
                                                'actual_paid_amount' => (float) $row['net_amount'],
                                                'open_advances' => (float) $row['open_advances'],
                                            ], JSON_UNESCAPED_UNICODE) ?>)'>صرف الراتب</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-4">لا توجد بيانات رواتب ضمن هذا الشهر.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">سجل المدفوعات</div>
        <div class="card-body">
            <?php if ($paymentHistory): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>الرقم</th>
                                <th>الموظف</th>
                                <th>الشهر</th>
                                <th>الإجمالي</th>
                                <th>المدفوع</th>
                                <th>الطريقة</th>
                                <th>مدفوع بواسطة</th>
                                <th>إجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paymentHistory as $history): ?>
                                <tr>
                                    <td><?= htmlspecialchars($history['payroll_number']) ?></td>
                                    <td><?= htmlspecialchars($history['employee_name']) ?></td>
                                    <td><?= htmlspecialchars($history['payroll_month']) ?></td>
                                    <td><?= format_amount((float) $history['gross_amount']) ?></td>
                                    <td><?= format_amount((float) ($history['actual_paid_amount'] ?? $history['net_amount'])) ?></td>
                                    <td><?= htmlspecialchars(get_status_name($history['payment_method'])) ?></td>
                                    <td><?= htmlspecialchars($history['paid_by_name'] ?: '-') ?></td>
                                    <td>
                                        <form method="POST" onsubmit="return confirm('هل تريد عكس هذا الصرف؟');" class="d-inline">
                                            <?= csrf_input() ?>
                                            <input type="hidden" name="action" value="reverse_salary">
                                            <input type="hidden" name="salary_payment_id" value="<?= (int) $history['id'] ?>">
                                            <input type="hidden" name="reason" value="عكس راتب من سجل المدفوعات">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">عكس</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-4">لا توجد عمليات صرف مسجلة لهذا الشهر.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="payrollModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <?= csrf_input() ?>
                <input type="hidden" name="action" value="pay_salary">
                <input type="hidden" name="employee_id" id="payrollEmployeeId" value="">
                <input type="hidden" name="month" id="payrollMonth" value="<?= htmlspecialchars($month) ?>">
                <div class="modal-header">
                    <h5 class="modal-title">صرف راتب</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <strong id="payrollEmployeeName">-</strong>
                        <div class="small text-muted">الشهر: <span id="payrollMonthLabel"><?= htmlspecialchars($month) ?></span></div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-4">
                            <div class="border rounded p-2 text-center">
                                <small class="text-muted d-block">الإجمالي المحسوب</small>
                                <strong id="payrollCalculatedGross">0.00</strong>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="border rounded p-2 text-center">
                                <small class="text-muted d-block">السلف</small>
                                <strong id="payrollAdvance">0.00</strong>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="border rounded p-2 text-center">
                                <small class="text-muted d-block">الصافي المتوقع</small>
                                <strong id="payrollExpectedNet">0.00</strong>
                            </div>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">الإجمالي المعتمد</label>
                            <input type="number" class="form-control" name="gross_amount_override" id="payrollGrossInput" step="0.01" min="0.01" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">المبلغ المصروف فعليًا</label>
                            <input type="number" class="form-control" name="actual_paid_amount" id="payrollActualPaidInput" step="0.01" min="0" required>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <div class="border rounded p-2 text-center">
                                <small class="text-muted d-block">السلفة المطبقة</small>
                                <strong id="payrollAdvanceApplied">0.00 <?= currency_symbol() ?></strong>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="border rounded p-2 text-center">
                                <small class="text-muted d-block">المتبقي</small>
                                <strong id="payrollRemaining">0.00 <?= currency_symbol() ?></strong>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">طريقة الدفع</label>
                        <select class="form-select" name="payment_method">
                            <option value="cash">كاش</option>
                            <option value="network">شبكة</option>
                            <option value="transfer">تحويل</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ملاحظات</label>
                        <textarea class="form-control" name="notes" rows="3" placeholder="أي ملاحظات مرتبطة بصرف الراتب"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success">حفظ الصرف</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function refreshPayrollPreview() {
    const gross = Number(document.getElementById('payrollGrossInput').value || 0);
    const actualPaid = Number(document.getElementById('payrollActualPaidInput').value || 0);
    const openAdvances = Number(document.getElementById('payrollActualPaidInput').dataset.openAdvances || 0);
    const difference = Math.max(0, gross - actualPaid);
    const advanceApplied = Math.min(openAdvances, difference);
    const remaining = Math.max(0, gross - actualPaid - advanceApplied);

    document.getElementById('payrollAdvanceApplied').textContent = advanceApplied.toFixed(2) + ' ' + <?= json_encode(currency_symbol()) ?>;
    document.getElementById('payrollRemaining').textContent = remaining.toFixed(2) + ' ' + <?= json_encode(currency_symbol()) ?>;
}

function openPayrollModal(payload) {
    document.getElementById('payrollEmployeeId').value = payload.employee_id || '';
    document.getElementById('payrollMonth').value = payload.month || '';
    document.getElementById('payrollMonthLabel').textContent = payload.month || '';
    document.getElementById('payrollEmployeeName').textContent = payload.employee_name || '-';
    document.getElementById('payrollCalculatedGross').textContent = Number(payload.gross_amount || 0).toFixed(2) + ' ' + <?= json_encode(currency_symbol()) ?>;
    document.getElementById('payrollAdvance').textContent = Number(payload.advances_deducted || 0).toFixed(2) + ' ' + <?= json_encode(currency_symbol()) ?>;
    document.getElementById('payrollExpectedNet').textContent = Number(payload.net_amount || 0).toFixed(2) + ' ' + <?= json_encode(currency_symbol()) ?>;
    document.getElementById('payrollGrossInput').value = Number(payload.gross_amount || 0).toFixed(2);
    document.getElementById('payrollActualPaidInput').value = Number(payload.actual_paid_amount ?? payload.net_amount ?? 0).toFixed(2);
    document.getElementById('payrollActualPaidInput').dataset.openAdvances = Number(payload.open_advances ?? payload.advances_deducted ?? 0).toFixed(2);
    refreshPayrollPreview();
}

document.addEventListener('DOMContentLoaded', function () {
    const grossInput = document.getElementById('payrollGrossInput');
    const actualPaidInput = document.getElementById('payrollActualPaidInput');
    if (grossInput) {
        grossInput.addEventListener('input', refreshPayrollPreview);
    }
    if (actualPaidInput) {
        actualPaidInput.addEventListener('input', refreshPayrollPreview);
    }
});
</script>

<?php include '../../includes/footer.php'; ?>
