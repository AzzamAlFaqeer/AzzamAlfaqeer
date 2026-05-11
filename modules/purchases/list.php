<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

require_permission('purchases');

$page_title = 'فواتير الشراء';
$error_message = '';

$search = trim((string) ($_GET['search'] ?? ''));
$supplierFilter = (int) ($_GET['supplier_id'] ?? 0);
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$sortBy = trim((string) ($_GET['sort_by'] ?? 'purchase_date'));
$sortDir = strtolower(trim((string) ($_GET['sort_dir'] ?? 'desc')));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;
$tenantId = current_tenant_id();

try {
    $suppliersSql = "SELECT id, name FROM suppliers WHERE is_active = 1";
    $suppliersParams = [];
    if (table_has_tenant($pdo, 'suppliers')) {
        $suppliersSql .= " AND tenant_id = ?";
        $suppliersParams[] = $tenantId;
    }
    $suppliersSql .= " ORDER BY name";
    $suppliersStmt = $pdo->prepare($suppliersSql);
    $suppliersStmt->execute($suppliersParams);
    $suppliers = $suppliersStmt->fetchAll();

    $whereClauses = ['1=1'];
    $params = [];
    if (table_has_tenant($pdo, 'purchases')) {
        $whereClauses[] = 'p.tenant_id = ?';
        $params[] = $tenantId;
    }

    if ($search !== '') {
        $whereClauses[] = '(p.purchase_number LIKE ? OR p.paper_invoice_number LIKE ? OR s.name LIKE ?)';
        $searchLike = '%' . $search . '%';
        $params[] = $searchLike;
        $params[] = $searchLike;
        $params[] = $searchLike;
    }

    if ($supplierFilter > 0) {
        $whereClauses[] = 'p.supplier_id = ?';
        $params[] = $supplierFilter;
    }

    if ($dateFrom !== '') {
        $whereClauses[] = 'p.purchase_date >= ?';
        $params[] = $dateFrom;
    }

    if ($dateTo !== '') {
        $whereClauses[] = 'p.purchase_date <= ?';
        $params[] = $dateTo;
    }

    if ($statusFilter === 'outstanding') {
        $whereClauses[] = 'p.remaining_amount > 0';
    } elseif ($statusFilter === 'paid') {
        $whereClauses[] = 'p.remaining_amount <= 0';
    }

    $whereSql = implode(' AND ', $whereClauses);

    $sortColumns = [
        'purchase_date' => 'p.purchase_date',
        'supplier' => 's.name',
        'total_amount' => 'p.total_amount',
        'remaining_amount' => 'p.remaining_amount',
        'purchase_number' => 'p.purchase_number',
    ];
    if (!isset($sortColumns[$sortBy])) {
        $sortBy = 'purchase_date';
    }
    if (!in_array($sortDir, ['asc', 'desc'], true)) {
        $sortDir = 'desc';
    }
    $orderBySql = $sortColumns[$sortBy] . ' ' . strtoupper($sortDir) . ', p.id DESC';

    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM purchases p
        LEFT JOIN suppliers s ON s.id = p.supplier_id
        WHERE {$whereSql}
    ");
    $countStmt->execute($params);
    $totalRecords = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalRecords / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $perPage;
$tenantId = current_tenant_id();
    }

    $summaryStmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(p.total_amount), 0) AS total_amount,
            COALESCE(SUM(p.cash_paid + p.network_paid), 0) AS total_paid,
            COALESCE(SUM(p.remaining_amount), 0) AS total_remaining
        FROM purchases p
        LEFT JOIN suppliers s ON s.id = p.supplier_id
        WHERE {$whereSql}
    ");
    $summaryStmt->execute($params);
    $summary = $summaryStmt->fetch();

    $itemsCountSql = "(SELECT COUNT(*) FROM purchase_items pi WHERE pi.purchase_id = p.id";
    if (table_has_tenant($pdo, 'purchase_items')) {
        $itemsCountSql .= " AND pi.tenant_id = " . (int) $tenantId;
    }
    $itemsCountSql .= ")";

    $listStmt = $pdo->prepare("
        SELECT
            p.*,
            s.name AS supplier_name,
            {$itemsCountSql} AS items_count
        FROM purchases p
        LEFT JOIN suppliers s ON s.id = p.supplier_id        WHERE {$whereSql}
        ORDER BY {$orderBySql}
        LIMIT {$perPage} OFFSET {$offset}
    ");
    $listStmt->execute($params);
    $purchases = $listStmt->fetchAll();
} catch (PDOException $e) {
    $error_message = $e->getMessage();
    $suppliers = [];
    $purchases = [];
    $summary = ['total_amount' => 0, 'total_paid' => 0, 'total_remaining' => 0];
    $totalRecords = 0;
    $totalPages = 1;
}

function purchase_list_link(array $overrides = []): string
{
    $query = array_merge($_GET, $overrides);
    return 'list.php?' . http_build_query($query);
}

include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="mb-1">استعراض فواتير الشراء</h2>
            <p class="text-muted mb-0">راجع كل فواتير الموردين مع التصفية والفرز والوصول السريع للتفاصيل.</p>
        </div>
        <a href="index.php" class="btn btn-primary">
            <i class="fas fa-plus"></i>
            <span>فاتورة شراء جديدة</span>
        </a>
    </div>

    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card h-100"><div class="card-body"><div class="text-muted mb-2">إجمالي الفواتير</div><div class="h4 mb-0"><?php echo $totalRecords; ?></div></div></div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card h-100"><div class="card-body"><div class="text-muted mb-2">إجمالي المشتريات</div><div class="h4 mb-0"><?php echo number_format((float) ($summary['total_amount'] ?? 0), 2); ?> ر.س</div></div></div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card h-100"><div class="card-body"><div class="text-muted mb-2">المتبقي</div><div class="h4 mb-0 text-danger"><?php echo number_format((float) ($summary['total_remaining'] ?? 0), 2); ?> ر.س</div></div></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">قائمة فواتير الشراء</div>
        <div class="card-body">
            <form method="GET" class="row g-3 mb-3">
                <div class="col-md-3">
                    <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="بحث بالرقم أو المورد">
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="supplier_id">
                        <option value="0">كل الموردين</option>
                        <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?php echo (int) $supplier['id']; ?>" <?php echo $supplierFilter === (int) $supplier['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($supplier['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>">
                </div>
                <div class="col-md-2">
                    <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>">
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="status">
                        <option value="">كل الحالات</option>
                        <option value="paid" <?php echo $statusFilter === 'paid' ? 'selected' : ''; ?>>مسددة</option>
                        <option value="outstanding" <?php echo $statusFilter === 'outstanding' ? 'selected' : ''; ?>>عليها رصيد</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="sort_by">
                        <option value="purchase_date" <?php echo $sortBy === 'purchase_date' ? 'selected' : ''; ?>>فرز بالتاريخ</option>
                        <option value="supplier" <?php echo $sortBy === 'supplier' ? 'selected' : ''; ?>>فرز بالمورد</option>
                        <option value="total_amount" <?php echo $sortBy === 'total_amount' ? 'selected' : ''; ?>>فرز بالإجمالي</option>
                        <option value="remaining_amount" <?php echo $sortBy === 'remaining_amount' ? 'selected' : ''; ?>>فرز بالمتبقي</option>
                        <option value="purchase_number" <?php echo $sortBy === 'purchase_number' ? 'selected' : ''; ?>>فرز برقم النظام</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="sort_dir">
                        <option value="desc" <?php echo $sortDir === 'desc' ? 'selected' : ''; ?>>تنازلي</option>
                        <option value="asc" <?php echo $sortDir === 'asc' ? 'selected' : ''; ?>>تصاعدي</option>
                    </select>
                </div>
                <div class="col-md-12 d-flex gap-2 flex-wrap">
                    <button type="submit" class="btn btn-outline-primary">تصفية</button>
                    <a href="list.php" class="btn btn-outline-secondary">إعادة ضبط</a>
                    <a href="index.php" class="btn btn-primary">إضافة فاتورة شراء</a>
                </div>
            </form>

            <?php if ($purchases): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>رقم النظام</th>
                                <th>الورقية</th>
                                <th>المورد</th>
                                <th>التاريخ</th>
                                <th>عدد البنود</th>
                                <th>الإجمالي</th>
                                <th>المدفوع</th>
                                <th>المتبقي</th>
                                <th>الملف</th>
                                <th>التفاصيل</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($purchases as $purchase): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($purchase['purchase_number']); ?></td>
                                    <td><?php echo htmlspecialchars($purchase['paper_invoice_number'] ?: '-'); ?></td>
                                    <td><?php echo htmlspecialchars($purchase['supplier_name'] ?: '-'); ?></td>
                                    <td><?php echo htmlspecialchars($purchase['purchase_date']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo (int) $purchase['items_count']; ?></span></td>
                                    <td><?php echo number_format((float) $purchase['total_amount'], 2); ?> ر.س</td>
                                    <td><?php echo number_format((float) $purchase['cash_paid'] + (float) $purchase['network_paid'], 2); ?> ر.س</td>
                                    <td class="<?php echo (float) $purchase['remaining_amount'] > 0 ? 'text-danger fw-bold' : 'text-success fw-bold'; ?>"><?php echo number_format((float) $purchase['remaining_amount'], 2); ?> ر.س</td>
                                    <td>
                                        <?php if (!empty($purchase['paper_invoice_pdf'])): ?>
                                            <a href="/car_detailing_system/<?php echo htmlspecialchars($purchase['paper_invoice_pdf']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">PDF</a>
                                        <?php else: ?>-
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="view.php?id=<?php echo (int) $purchase['id']; ?>" class="btn btn-sm btn-primary">عرض</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                    <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
                        <div class="text-muted">الصفحة <?php echo $page; ?> من <?php echo $totalPages; ?></div>
                        <div class="d-flex gap-2">
                            <?php if ($page > 1): ?>
                                <a class="btn btn-outline-secondary btn-sm" href="<?php echo htmlspecialchars(purchase_list_link(['page' => $page - 1])); ?>">السابق</a>
                            <?php endif; ?>
                            <?php if ($page < $totalPages): ?>
                                <a class="btn btn-outline-secondary btn-sm" href="<?php echo htmlspecialchars(purchase_list_link(['page' => $page + 1])); ?>">التالي</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="text-center text-muted py-4">لا توجد فواتير شراء ضمن هذا النطاق.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
