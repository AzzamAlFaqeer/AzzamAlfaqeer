<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';

require_permission('expenses');

$page_title = 'إدارة المصروفات';
$success_message = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['error_message']);
$tenantId = current_tenant_id();

function expenses_redirect_with_flash(string $message, array $query = []): void
{
    $_SESSION['success_message'] = $message;
    $url = 'index.php';
    if ($query) {
        $url .= '?' . http_build_query($query);
    }
    header('Location: ' . $url);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $amount = (float) ($_POST['amount'] ?? 0);
        $expenseDate = $_POST['expense_date'] ?? date('Y-m-d');
        $description = clean_input($_POST['description'] ?? '');
        $referenceNumber = clean_input($_POST['reference_number'] ?? '');
        $paymentMethod = $_POST['payment_method'] ?? 'cash';

        if ($categoryId <= 0) {
            $error_message = 'الرجاء اختيار تصنيف للمصروف.';
        } elseif ($amount <= 0) {
            $error_message = 'يجب أن تكون قيمة المصروف أكبر من الصفر.';
        } else {
            try {
                $result = record_expense_transaction($pdo, [
                    'category_id' => $categoryId,
                    'amount' => $amount,
                    'expense_date' => $expenseDate,
                    'description' => $description,
                    'reference_number' => $referenceNumber,
                    'payment_method' => $paymentMethod,
                    'paid_by' => $_SESSION['user_id'],
                    'created_by' => $_SESSION['user_id'],
                ]);

                log_activity($pdo, 'expense_add', 'Expense added: ' . $result['category_name'] . ' - ' . $result['amount'] . ' SAR', [
                    'module' => 'expenses',
                    'entity_type' => 'expense',
                    'entity_id' => $result['expense_id'],
                    'before_data' => [
                        'category_id' => (int) $categoryId,
                        'amount' => (float) $amount,
                        'expense_date' => (string) $expenseDate,
                        'payment_method' => (string) $paymentMethod,
                    ],
                    'after_data' => $result,
                ]);

                expenses_redirect_with_flash('تم تسجيل المصروف بنجاح: ' . $result['category_name'], array_filter([
                    'search' => $_GET['search'] ?? '',
                    'category' => $_GET['category'] ?? '',
                    'date_from' => $_GET['date_from'] ?? '',
                    'date_to' => $_GET['date_to'] ?? '',
                    'page' => $_GET['page'] ?? '',
                ], static fn ($value) => $value !== '' && $value !== null));
            } catch (Throwable $e) {
                $error_message = $e->getMessage();
            }
        }
    }

    if ($action === 'reverse') {
        try {
            $expenseId = (int) ($_POST['expense_id'] ?? 0);
            $reason = trim((string) ($_POST['reason'] ?? 'عكس مصروف من شاشة المصروفات'));

            reverse_expense_transaction($pdo, $expenseId, $reason, (int) $_SESSION['user_id']);

            log_activity($pdo, 'expense_reverse', 'Expense reversed', [
                'module' => 'expenses',
                'entity_type' => 'expense',
                'entity_id' => $expenseId,
                'reason' => $reason,
                'before_data' => [
                    'expense_id' => $expenseId,
                    'reason' => $reason,
                ],
            ]);

            expenses_redirect_with_flash('تم عكس المصروف بنجاح.', array_filter([
                'search' => $_GET['search'] ?? '',
                'category' => $_GET['category'] ?? '',
                'date_from' => $_GET['date_from'] ?? '',
                'date_to' => $_GET['date_to'] ?? '',
                'page' => $_GET['page'] ?? '',
            ], static fn ($value) => $value !== '' && $value !== null));
        } catch (Throwable $e) {
            $error_message = $e->getMessage();
        }
    }
}

$search = trim((string) ($_GET['search'] ?? ''));
$categoryFilter = trim((string) ($_GET['category'] ?? ''));
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$whereClauses = ['e.tenant_id = ?'];
$params = [$tenantId];

if ($search !== '') {
    $whereClauses[] = '(e.description LIKE ? OR e.reference_number LIKE ? OR ec.name LIKE ?)';
    $searchLike = '%' . $search . '%';
    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchLike;
}

if ($categoryFilter !== '') {
    $whereClauses[] = 'e.category_id = ?';
    $params[] = $categoryFilter;
}

if ($dateFrom !== '') {
    $whereClauses[] = 'e.expense_date >= ?';
    $params[] = $dateFrom;
}

if ($dateTo !== '') {
    $whereClauses[] = 'e.expense_date <= ?';
    $params[] = $dateTo;
}

$whereSql = implode(' AND ', $whereClauses);

try {
    $categoriesStmt = $pdo->prepare('SELECT id, name FROM expense_categories WHERE is_active = 1 AND tenant_id = ? ORDER BY name');
    $categoriesStmt->execute([$tenantId]);
    $categories = $categoriesStmt->fetchAll();

    $countStmt = $pdo->prepare("SELECT COUNT(*) AS total FROM expenses e LEFT JOIN expense_categories ec ON ec.id = e.category_id WHERE {$whereSql}");
    $countStmt->execute($params);
    $totalRecords = (int) $countStmt->fetchColumn();

    $listStmt = $pdo->prepare("SELECT e.*, ec.name AS category_name, creator.full_name AS created_by_name, voider.full_name AS voided_by_name FROM expenses e LEFT JOIN expense_categories ec ON ec.id = e.category_id LEFT JOIN users creator ON creator.id = e.created_by LEFT JOIN users voider ON voider.id = e.voided_by WHERE {$whereSql} ORDER BY e.expense_date DESC, e.id DESC LIMIT {$perPage} OFFSET {$offset}");
    $listStmt->execute($params);
    $expenses = $listStmt->fetchAll();

    $totalsStmt = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN COALESCE(e.is_void,0)=0 THEN amount ELSE 0 END), 0) AS total_amount, COALESCE(SUM(CASE WHEN COALESCE(e.is_void,0)=0 AND payment_method='cash' THEN amount ELSE 0 END), 0) AS cash_total, COALESCE(SUM(CASE WHEN COALESCE(e.is_void,0)=0 AND payment_method='network' THEN amount ELSE 0 END), 0) AS network_total FROM expenses e LEFT JOIN expense_categories ec ON ec.id = e.category_id WHERE {$whereSql}");
    $totalsStmt->execute($params);
    $totals = $totalsStmt->fetch();
} catch (PDOException $e) {
    $error_message = 'تعذر تحميل بيانات المصروفات: ' . $e->getMessage();
    $categories = [];
    $expenses = [];
    $totals = ['total_amount' => 0, 'cash_total' => 0, 'network_total' => 0];
    $totalRecords = 0;
}

include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <input type="text" class="form-control" name="search" placeholder="بحث في الوصف أو المرجع أو التصنيف" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="category">
                        <option value="">كل التصنيفات</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo (int) $category['id']; ?>" <?php echo $categoryFilter == $category['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>">
                </div>
                <div class="col-md-2">
                    <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>">
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-outline-primary w-100"><i class="fas fa-search"></i></button>
                </div>
                <div class="col-md-2 text-end d-flex gap-2 justify-content-end flex-wrap">
                    <a href="transfers.php" class="btn btn-outline-primary">التحويلات</a>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#expenseModal">إضافة مصروف</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="text-muted mb-2">إجمالي المصروفات النشطة</div>
                    <div class="h3 mb-0 text-danger"><?php echo number_format((float) $totals['total_amount'], 2); ?> ر.س</div>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="text-muted mb-2">مصروفات كاش</div>
                    <div class="h3 mb-0 text-success"><?php echo number_format((float) $totals['cash_total'], 2); ?> ر.س</div>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="text-muted mb-2">مصروفات شبكة</div>
                    <div class="h3 mb-0 text-primary"><?php echo number_format((float) $totals['network_total'], 2); ?> ر.س</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">قائمة المصروفات (<?php echo $totalRecords; ?>)</div>
        <div class="card-body">
            <?php if ($expenses): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>التصنيف</th>
                                <th>المبلغ</th>
                                <th>التاريخ</th>
                                <th>الوصف</th>
                                <th>طريقة الدفع</th>
                                <th>المرجع</th>
                                <th>الحالة</th>
                                <th>سجل الإلغاء</th>
                                <th>المستخدم</th>
                                <th>الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $counter = $offset + 1; foreach ($expenses as $expense): $descriptionText = trim((string) ($expense['description'] ?? '')); ?>
                                <tr>
                                    <td><?php echo $counter++; ?></td>
                                    <td><?php echo htmlspecialchars($expense['category_name'] ?? 'غير محدد'); ?></td>
                                    <td class="text-danger fw-bold"><?php echo number_format((float) $expense['amount'], 2); ?> ر.س</td>
                                    <td><?php echo htmlspecialchars($expense['expense_date']); ?></td>
                                    <td><?php echo $descriptionText === '' ? '-' : htmlspecialchars(mb_strlen($descriptionText) > 60 ? mb_substr($descriptionText, 0, 60) . '...' : $descriptionText); ?></td>
                                    <td>
                                        <span class="badge <?php echo $expense['payment_method'] === 'cash' ? 'bg-success' : 'bg-primary'; ?>">
                                            <?php echo htmlspecialchars(get_status_name($expense['payment_method'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($expense['reference_number'] ?: '-'); ?></td>
                                    <td>
                                        <?php echo (int) ($expense['is_void'] ?? 0) === 1 ? '<span class="badge bg-danger">ملغي</span>' : '<span class="badge bg-success">نشط</span>'; ?>
                                    </td>
                                    <td>
                                        <?php if ((int) ($expense['is_void'] ?? 0) === 1): ?>
                                            <div class="small text-danger"><?php echo htmlspecialchars($expense['voided_by_name'] ?: '-'); ?></div>
                                            <div class="small text-muted"><?php echo htmlspecialchars($expense['voided_at'] ?: '-'); ?></div>
                                            <div class="small"><?php echo htmlspecialchars($expense['void_reason'] ?: '-'); ?></div>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($expense['created_by_name'] ?: '-'); ?></td>
                                    <td>
                                        <?php if ((int) ($expense['is_void'] ?? 0) === 0): ?>
                                            <form method="POST" onsubmit="return confirm('هل تريد عكس هذا المصروف؟');" class="d-inline">
                                                <?php echo csrf_input(); ?>
                                                <input type="hidden" name="action" value="reverse">
                                                <input type="hidden" name="expense_id" value="<?php echo (int) $expense['id']; ?>">
                                                <input type="hidden" name="reason" value="عكس مصروف من شاشة المصروفات">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">عكس</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted">تم العكس</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php echo paginate($totalRecords, $perPage, $page, 'index.php?search=' . urlencode($search) . '&category=' . urlencode($categoryFilter) . '&date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo)); ?>
            <?php else: ?>
                <div class="text-center text-muted py-5">لا توجد مصروفات ضمن هذه النتائج.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="expenseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <?php echo csrf_input(); ?>
                <div class="modal-header">
                    <h5 class="modal-title">إضافة مصروف جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">تصنيف المصروف</label>
                        <select class="form-select" name="category_id" required>
                            <option value="">اختر التصنيف</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo (int) $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">المبلغ</label>
                        <input type="number" class="form-control" name="amount" step="0.01" min="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">التاريخ</label>
                        <input type="date" class="form-control" name="expense_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">طريقة الدفع</label>
                        <select class="form-select" name="payment_method" required>
                            <option value="cash">كاش</option>
                            <option value="network">شبكة / بنكي</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الوصف</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">المرجع</label>
                        <input type="text" class="form-control" name="reference_number" placeholder="رقم أو مرجع اختياري">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إغلاق</button>
                    <button type="submit" class="btn btn-primary">حفظ المصروف</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
