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

$page_title = ar_text('\u0633\u0644\u0641 \u0648\u062e\u0635\u0648\u0645\u0627\u062a \u0627\u0644\u0645\u0648\u0638\u0641\u064a\u0646');
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add_advance') {
            $result = record_employee_advance_transaction($pdo, [
                'employee_id' => (int) ($_POST['employee_id'] ?? 0),
                'amount' => (float) ($_POST['amount'] ?? 0),
                'advance_date' => $_POST['entry_date'] ?? date('Y-m-d'),
                'payment_method' => $_POST['payment_method'] ?? 'cash',
                'notes' => clean_input($_POST['notes'] ?? ''),
                'paid_by' => (int) ($_SESSION['user_id'] ?? 0),
                'created_by' => (int) ($_SESSION['user_id'] ?? 0),
            ]);
            $success_message = 'تم تسجيل سلفة بنجاح: ' . $result['advance_number'];
        } elseif ($action === 'reverse_advance') {
            $result = reverse_employee_advance_transaction(
                $pdo,
                (int) ($_POST['advance_id'] ?? 0),
                trim((string) ($_POST['reason'] ?? 'عكس سلفة من شاشة السلف والغرامات')),
                (int) ($_SESSION['user_id'] ?? 0)
            );
            $success_message = 'تم عكس سلفة الموظف ' . $result['employee_name'] . ' برقم ' . $result['advance_number'] . '.';
        } elseif ($action === 'add_penalty') {
            $result = record_employee_penalty($pdo, [
                'employee_id' => (int) ($_POST['employee_id'] ?? 0),
                'penalty_date' => $_POST['entry_date'] ?? date('Y-m-d'),
                'penalty_type' => $_POST['penalty_type'] ?? 'other',
                'amount' => (float) ($_POST['amount'] ?? 0),
                'reason' => clean_input($_POST['reason'] ?? ''),
                'notes' => clean_input($_POST['notes'] ?? ''),
                'created_by' => (int) ($_SESSION['user_id'] ?? 0),
            ]);
            $success_message = 'تم تسجيل غرامة بنجاح: ' . $result['penalty_number'];
        }
    } catch (Throwable $e) {
        $error_message = $e->getMessage();
    }
}

$employeeId = (int) ($_GET['employee_id'] ?? 0);
$type = trim((string) ($_GET['type'] ?? ''));
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$tenantId = current_tenant_id();

$employees = [];
$advances = [];
$penalties = [];
$totals = ['advances' => 0.0, 'open_advances' => 0.0, 'penalties' => 0.0, 'open_penalties' => 0.0];

try {
    if (!table_exists($pdo, 'employee_advances') || !table_exists($pdo, 'employee_penalties')) {
        throw new RuntimeException('يلزم تنفيذ تحديث قاعدة البيانات الخاص بالسلف والغرامات أولاً.');
    }

    $employeeSql = 'SELECT id, name FROM employees WHERE is_active = 1';
    if (table_has_tenant($pdo, 'employees')) {
        $employeeSql .= ' AND tenant_id = ' . (int) $tenantId;
    }
    $employeeSql .= ' ORDER BY name';
    $employees = $pdo->query($employeeSql)->fetchAll();

    $advSql = "SELECT a.*, e.name AS employee_name FROM employee_advances a INNER JOIN employees e ON e.id = a.employee_id";
    if (table_has_tenant($pdo, 'employees')) {
        $advSql .= ' AND e.tenant_id = ' . (int) $tenantId;
    }
    $advSql .= " WHERE COALESCE(a.is_void,0)=0";
    if (table_has_tenant($pdo, 'employee_advances')) {
        $advSql .= ' AND a.tenant_id = ' . (int) $tenantId;
    }
    $advParams = [];
    if ($employeeId > 0) {
        $advSql .= ' AND a.employee_id = ?';
        $advParams[] = $employeeId;
    }
    if ($dateFrom !== '') {
        $advSql .= ' AND a.advance_date >= ?';
        $advParams[] = $dateFrom;
    }
    if ($dateTo !== '') {
        $advSql .= ' AND a.advance_date <= ?';
        $advParams[] = $dateTo;
    }
    $advSql .= ' ORDER BY a.advance_date DESC, a.id DESC';
    $advStmt = $pdo->prepare($advSql);
    $advStmt->execute($advParams);
    $advances = $advStmt->fetchAll();

    $penSql = "SELECT p.*, e.name AS employee_name FROM employee_penalties p INNER JOIN employees e ON e.id = p.employee_id";
    if (table_has_tenant($pdo, 'employees')) {
        $penSql .= ' AND e.tenant_id = ' . (int) $tenantId;
    }
    $penSql .= " WHERE COALESCE(p.is_void,0)=0";
    if (table_has_tenant($pdo, 'employee_penalties')) {
        $penSql .= ' AND p.tenant_id = ' . (int) $tenantId;
    }
    $penParams = [];
    if ($employeeId > 0) {
        $penSql .= ' AND p.employee_id = ?';
        $penParams[] = $employeeId;
    }
    if ($type !== '' && in_array($type, ['absence', 'late', 'other'], true)) {
        $penSql .= ' AND p.penalty_type = ?';
        $penParams[] = $type;
    }
    if ($dateFrom !== '') {
        $penSql .= ' AND p.penalty_date >= ?';
        $penParams[] = $dateFrom;
    }
    if ($dateTo !== '') {
        $penSql .= ' AND p.penalty_date <= ?';
        $penParams[] = $dateTo;
    }
    $penSql .= ' ORDER BY p.penalty_date DESC, p.id DESC';
    $penStmt = $pdo->prepare($penSql);
    $penStmt->execute($penParams);
    $penalties = $penStmt->fetchAll();

    foreach ($advances as $advance) {
        $totals['advances'] += (float) $advance['amount'];
        $totals['open_advances'] += max(0, (float) $advance['amount'] - (float) $advance['settled_amount']);
    }
    foreach ($penalties as $penalty) {
        $totals['penalties'] += (float) $penalty['amount'];
        $totals['open_penalties'] += max(0, (float) $penalty['amount'] - (float) $penalty['settled_amount']);
    }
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
                    <label class="form-label">الموظف</label>
                    <select class="form-select" name="employee_id">
                        <option value="">جميع الموظفين</option>
                        <?php foreach ($employees as $employee): ?>
                            <option value="<?= (int) $employee['id'] ?>" <?= $employeeId === (int) $employee['id'] ? 'selected' : '' ?>><?= htmlspecialchars($employee['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">نوع الغرامة</label>
                    <select class="form-select" name="type">
                        <option value="">كل الأنواع</option>
                        <option value="absence" <?= $type === 'absence' ? 'selected' : '' ?>>غياب</option>
                        <option value="late" <?= $type === 'late' ? 'selected' : '' ?>>تأخير</option>
                        <option value="other" <?= $type === 'other' ? 'selected' : '' ?>>أخرى</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">من تاريخ</label>
                    <input type="date" class="form-control" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">إلى تاريخ</label>
                    <input type="date" class="form-control" name="date_to" value="<?= htmlspecialchars($dateTo) ?>">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary flex-fill">تحديث</button>
                    <button type="button" class="btn btn-outline-success flex-fill" data-bs-toggle="modal" data-bs-target="#advanceModal">سلفة جديدة</button>
                    <button type="button" class="btn btn-danger flex-fill" data-bs-toggle="modal" data-bs-target="#penaltyModal">غرامة جديدة</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="h4"><?= number_format($totals['advances'], 2) ?></div><small>إجمالي السلف</small></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="h4 text-danger"><?= number_format($totals['open_advances'], 2) ?></div><small>السلف المفتوحة</small></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="h4"><?= number_format($totals['penalties'], 2) ?></div><small>إجمالي الغرامات</small></div></div></div>
        <div class="col-md-3 mb-3"><div class="card h-100"><div class="card-body text-center"><div class="h4 text-danger"><?= number_format($totals['open_penalties'], 2) ?></div><small>الغرامات غير المسواة</small></div></div></div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>سجل السلف</span>
            <span class="small text-muted">السلفة التي سويت مع راتب لا يمكن عكسها قبل عكس الراتب المرتبط</span>
        </div>
        <div class="card-body">
            <?php if ($advances): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>الرقم</th>
                                <th>الموظف</th>
                                <th>التاريخ</th>
                                <th>المبلغ</th>
                                <th>المسوى</th>
                                <th>المتبقي</th>
                                <th>الطريقة</th>
                                <th>ملاحظات</th>
                                <th>الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($advances as $advance): $remaining = max(0, (float) $advance['amount'] - (float) $advance['settled_amount']); ?>
                                <tr>
                                    <td><?= htmlspecialchars($advance['advance_number']) ?></td>
                                    <td><?= htmlspecialchars($advance['employee_name']) ?></td>
                                    <td><?= htmlspecialchars($advance['advance_date']) ?></td>
                                    <td><?= number_format((float) $advance['amount'], 2) ?> ر.س</td>
                                    <td><?= number_format((float) $advance['settled_amount'], 2) ?> ر.س</td>
                                    <td class="<?= $remaining > 0 ? 'text-danger fw-bold' : 'text-success' ?>"><?= number_format($remaining, 2) ?> ر.س</td>
                                    <td><?= htmlspecialchars(get_status_name($advance['payment_method'])) ?></td>
                                    <td><?= htmlspecialchars($advance['notes'] ?: '-') ?></td>
                                    <td>
                                        <?php if ((float) $advance['settled_amount'] <= 0): ?>
                                            <form method="POST" onsubmit="return confirm('تأكيد عكس هذه السلفة؟');" class="d-inline">
                                                <?= csrf_input() ?>
                                                <input type="hidden" name="action" value="reverse_advance">
                                                <input type="hidden" name="advance_id" value="<?= (int) $advance['id'] ?>">
                                                <input type="hidden" name="reason" value="عكس سلفة من شاشة السلف والغرامات">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">عكس</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted small">مرتبطة براتب</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-4">لا توجد سلف ضمن هذا النطاق.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">سجل الغرامات والخصومات</div>
        <div class="card-body">
            <?php if ($penalties): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>الرقم</th>
                                <th>الموظف</th>
                                <th>التاريخ</th>
                                <th>النوع</th>
                                <th>المبلغ</th>
                                <th>المسوى</th>
                                <th>المتبقي</th>
                                <th>السبب</th>
                                <th>ملاحظات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($penalties as $penalty): $remaining = max(0, (float) $penalty['amount'] - (float) $penalty['settled_amount']); ?>
                                <tr>
                                    <td><?= htmlspecialchars($penalty['penalty_number']) ?></td>
                                    <td><?= htmlspecialchars($penalty['employee_name']) ?></td>
                                    <td><?= htmlspecialchars($penalty['penalty_date']) ?></td>
                                    <td><?= htmlspecialchars(get_status_name($penalty['penalty_type'])) ?></td>
                                    <td><?= number_format((float) $penalty['amount'], 2) ?> ر.س</td>
                                    <td><?= number_format((float) $penalty['settled_amount'], 2) ?> ر.س</td>
                                    <td class="<?= $remaining > 0 ? 'text-danger fw-bold' : 'text-success' ?>"><?= number_format($remaining, 2) ?> ر.س</td>
                                    <td><?= htmlspecialchars($penalty['reason']) ?></td>
                                    <td><?= htmlspecialchars($penalty['notes'] ?: '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-4">لا توجد غرامات أو خصومات ضمن هذا النطاق.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="advanceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?= csrf_input() ?>
                <input type="hidden" name="action" value="add_advance">
                <div class="modal-header"><h5 class="modal-title">تسجيل سلفة</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">الموظف</label><select class="form-select" name="employee_id" required><option value="">اختر الموظف</option><?php foreach ($employees as $employee): ?><option value="<?= (int) $employee['id'] ?>" <?= $employeeId === (int) $employee['id'] ? 'selected' : '' ?>><?= htmlspecialchars($employee['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="mb-3"><label class="form-label">التاريخ</label><input type="date" class="form-control" name="entry_date" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="mb-3"><label class="form-label">المبلغ</label><input type="number" class="form-control" name="amount" step="0.01" min="0.01" required></div>
                    <div class="mb-3"><label class="form-label">طريقة الدفع</label><select class="form-select" name="payment_method"><option value="cash">كاش</option><option value="network">شبكة</option></select></div>
                    <div class="mb-3"><label class="form-label">ملاحظات</label><textarea class="form-control" name="notes" rows="3"></textarea></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button><button type="submit" class="btn btn-success">حفظ السلفة</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="penaltyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?= csrf_input() ?>
                <input type="hidden" name="action" value="add_penalty">
                <div class="modal-header"><h5 class="modal-title">تسجيل غرامة أو خصم</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">الموظف</label><select class="form-select" name="employee_id" required><option value="">اختر الموظف</option><?php foreach ($employees as $employee): ?><option value="<?= (int) $employee['id'] ?>" <?= $employeeId === (int) $employee['id'] ? 'selected' : '' ?>><?= htmlspecialchars($employee['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="mb-3"><label class="form-label">التاريخ</label><input type="date" class="form-control" name="entry_date" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="mb-3"><label class="form-label">النوع</label><select class="form-select" name="penalty_type" required><option value="absence">غياب</option><option value="late">تأخير</option><option value="other">أخرى</option></select></div>
                    <div class="mb-3"><label class="form-label">المبلغ</label><input type="number" class="form-control" name="amount" step="0.01" min="0.01" required></div>
                    <div class="mb-3"><label class="form-label">سبب الغرامة أو الخصم</label><textarea class="form-control" name="reason" rows="3" required></textarea></div>
                    <div class="mb-3"><label class="form-label">ملاحظات إضافية</label><textarea class="form-control" name="notes" rows="2"></textarea></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button><button type="submit" class="btn btn-danger">حفظ الغرامة</button></div>
            </form>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
