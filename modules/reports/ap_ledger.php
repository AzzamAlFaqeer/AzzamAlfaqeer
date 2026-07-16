<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

require_permission('reports');

$tenantId = current_tenant_id();
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$supplierId = $_GET['supplier_id'] ?? null;

$where = "p.tenant_id = ? AND p.is_active = 1 AND p.remaining_amount > 0";
$params = [$tenantId];

if ($supplierId) {
    $where .= " AND p.supplier_id = ?";
    $params[] = $supplierId;
}

$stmt = $pdo->prepare("
    SELECT 
        s.id AS supplier_id, s.name AS supplier_name, s.phone,
        p.id AS purchase_id, p.purchase_number, p.purchase_date,
        p.total_amount, p.paid_amount, p.remaining_amount,
        EXTRACT(DAY FROM (?::date - p.purchase_date)) AS days_overdue
    FROM suppliers s
    JOIN purchases p ON p.supplier_id = s.id
    WHERE {$where}
    ORDER BY days_overdue DESC, p.purchase_date ASC
");
$stmt->execute(array_merge([$dateTo], $params));
$purchases = $stmt->fetchAll();

$summary = ['current' => 0, 'days_30' => 0, 'days_60' => 0, 'days_90' => 0, 'over_90' => 0, 'total' => 0];
foreach ($purchases as $p) {
    $days = (int) ($p['days_overdue'] ?? 0);
    if ($days <= 0) $summary['current'] += $p['remaining_amount'];
    elseif ($days <= 30) $summary['days_30'] += $p['remaining_amount'];
    elseif ($days <= 60) $summary['days_60'] += $p['remaining_amount'];
    elseif ($days <= 90) $summary['days_90'] += $p['remaining_amount'];
    else $summary['over_90'] += $p['remaining_amount'];
    $summary['total'] += $p['remaining_amount'];
}

$suppliersStmt = $pdo->prepare("
    SELECT s.id, s.name 
    FROM suppliers s 
    WHERE s.tenant_id = ? AND s.is_active = 1 
    ORDER BY s.name
");
$suppliersStmt->execute([$tenantId]);
$suppliers = $suppliersStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>دفتر ذمم الموردين</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f5f5f5; }
        .bucket-current { background: #d4edda; }
        .bucket-30 { background: #fff3cd; }
        .bucket-60 { background: #ffeeba; }
        .bucket-90 { background: #f8d7da; }
        .bucket-over90 { background: #f5c6cb; }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="container py-4">
        <div class="card shadow-sm">
            <div class="card-header bg-warning d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-truck me-2"></i>دفتر ذمم الموردين (AP)</h5>
                <div>
                    <button class="btn btn-sm btn-light" onclick="window.print()"><i class="fas fa-print"></i> طباعة</button>
                    <a href="index.php" class="btn btn-sm btn-outline-light">رجوع</a>
                </div>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="form-label">حتى تاريخ</label>
                        <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($dateTo); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">المورد</label>
                        <select name="supplier_id" class="form-select">
                            <option value="">كل الموردين</option>
                            <?php foreach ($suppliers as $s): ?>
                                <option value="<?php echo $s['id']; ?>" <?php echo $supplierId == $s['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100">عرض</button>
                    </div>
                </form>
                
                <div class="row g-3 mb-4">
                    <div class="col-md-2">
                        <div class="card bucket-current">
                            <div class="card-body text-center">
                                <div class="text-muted small">حالي</div>
                                <div class="fs-5"><?php echo format_amount((float) $summary['current']); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bucket-30">
                            <div class="card-body text-center">
                                <div class="text-muted small">1-30 يوم</div>
                                <div class="fs-5"><?php echo format_amount((float) $summary['days_30']); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bucket-60">
                            <div class="card-body text-center">
                                <div class="text-muted small">31-60 يوم</div>
                                <div class="fs-5"><?php echo format_amount((float) $summary['days_60']); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bucket-90">
                            <div class="card-body text-center">
                                <div class="text-muted small">61-90 يوم</div>
                                <div class="fs-5"><?php echo format_amount((float) $summary['days_90']); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bucket-over90">
                            <div class="card-body text-center">
                                <div class="text-muted small">+90 يوم</div>
                                <div class="fs-5"><?php echo format_amount((float) $summary['over_90']); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-dark text-white">
                            <div class="card-body text-center">
                                <div class="small">الإجمالي</div>
                                <div class="fs-5"><?php echo format_amount((float) $summary['total']); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if (empty($purchases)): ?>
                    <div class="alert alert-success">لا توجد ذمم للموردين</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>المورد</th>
                                    <th>فاتورة الشراء</th>
                                    <th>التاريخ</th>
                                    <th>الأيام</th>
                                    <th class="text-end">الإجمالي</th>
                                    <th class="text-end">المدفوع</th>
                                    <th class="text-end">المتبقي</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($purchases as $p): ?>
                                    <?php $days = (int) ($p['days_overdue'] ?? 0); ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($p['supplier_name']); ?></td>
                                        <td><?php echo htmlspecialchars($p['purchase_number']); ?></td>
                                        <td><?php echo htmlspecialchars($p['purchase_date']); ?></td>
                                        <td><?php echo $days; ?></td>
                                        <td class="text-end"><?php echo format_amount((float) $p['total_amount']); ?></td>
                                        <td class="text-end"><?php echo format_amount((float) $p['paid_amount']); ?></td>
                                        <td class="text-end"><?php echo format_amount((float) $p['remaining_amount']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>
