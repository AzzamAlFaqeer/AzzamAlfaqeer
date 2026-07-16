<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

require_permission('reports');

$tenantId = current_tenant_id();
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$customerId = $_GET['customer_id'] ?? null;

$where = "i.tenant_id = ? AND i.is_void = 0 AND i.status != 'paid' AND i.remaining_credit > 0";
$params = [$tenantId];

if ($customerId) {
    $where .= " AND i.customer_id = ?";
    $params[] = $customerId;
}

$stmt = $pdo->prepare("
    SELECT 
        c.id AS customer_id, c.name AS customer_name, c.phone,
        i.id AS invoice_id, i.invoice_number, i.invoice_date,
        i.total_amount, i.cash_paid, i.network_paid, i.remaining_credit,
        i.status,
        EXTRACT(DAY FROM (?::date - i.invoice_date)) AS days_overdue
    FROM customers c
    JOIN invoices i ON i.customer_id = c.id
    WHERE {$where}
    ORDER BY days_overdue DESC, i.invoice_date ASC
");
$stmt->execute(array_merge([$dateTo], $params));
$invoices = $stmt->fetchAll();

$summary = ['current' => 0, 'days_30' => 0, 'days_60' => 0, 'days_90' => 0, 'over_90' => 0, 'total' => 0];
foreach ($invoices as $inv) {
    $days = (int) ($inv['days_overdue'] ?? 0);
    if ($days <= 0) $summary['current'] += $inv['remaining_credit'];
    elseif ($days <= 30) $summary['days_30'] += $inv['remaining_credit'];
    elseif ($days <= 60) $summary['days_60'] += $inv['remaining_credit'];
    elseif ($days <= 90) $summary['days_90'] += $inv['remaining_credit'];
    else $summary['over_90'] += $inv['remaining_credit'];
    $summary['total'] += $inv['remaining_credit'];
}

$customersStmt = $pdo->prepare("
    SELECT c.id, c.name 
    FROM customers c 
    WHERE c.tenant_id = ? AND c.is_active = 1 
    ORDER BY c.name
");
$customersStmt->execute([$tenantId]);
$customers = $customersStmt->fetchAll();

function aging_bucket(int $days): string {
    if ($days <= 0) return 'current';
    if ($days <= 30) return 'days_30';
    if ($days <= 60) return 'days_60';
    if ($days <= 90) return 'days_90';
    return 'over_90';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>دفتر تحصيل العملاء</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f5f5f5; }
        .bucket-current { background: #d4edda; }
        .bucket-30 { background: #fff3cd; }
        .bucket-60 { background: #ffeeba; }
        .bucket-90 { background: #f8d7da; }
        .bucket-over90 { background: #f5c6cb; }
        .aging-badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="container py-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-hand-holding-dollar me-2"></i>دفتر تحصيل العملاء (AR)</h5>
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
                        <label class="form-label">العميل</label>
                        <select name="customer_id" class="form-select">
                            <option value="">كل العملاء</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo $customerId == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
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
                
                <?php if (empty($invoices)): ?>
                    <div class="alert alert-success">لا توجد ذمم مستحقة</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>العميل</th>
                                    <th>الفاتورة</th>
                                    <th>التاريخ</th>
                                    <th>الأيام</th>
                                    <th class="text-end">المبلغ</th>
                                    <th class="text-end">المدفوع</th>
                                    <th class="text-end">المتبقي</th>
                                    <th>الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($invoices as $inv): ?>
                                    <?php $days = (int) ($inv['days_overdue'] ?? 0); ?>
                                    <tr class="<?php echo 'bucket-' . str_replace(['current', 'days_', 'over'], ['', '', 'over'], aging_bucket($days)); ?>">
                                        <td><?php echo htmlspecialchars($inv['customer_name']); ?></td>
                                        <td><?php echo htmlspecialchars($inv['invoice_number']); ?></td>
                                        <td><?php echo htmlspecialchars($inv['invoice_date']); ?></td>
                                        <td><?php echo $days; ?></td>
                                        <td class="text-end"><?php echo format_amount((float) $inv['total_amount']); ?></td>
                                        <td class="text-end"><?php echo format_amount((float) ($inv['cash_paid'] + $inv['network_paid'])); ?></td>
                                        <td class="text-end"><?php echo format_amount((float) $inv['remaining_credit']); ?></td>
                                        <td>
                                            <?php if ($days > 90): ?>
                                                <span class="aging-badge bucket-over90">مخاطر</span>
                                            <?php elseif ($days > 60): ?>
                                                <span class="aging-badge bucket-90">تحذير</span>
                                            <?php elseif ($days > 30): ?>
                                                <span class="aging-badge bucket-60">تنبيه</span>
                                            <?php else: ?>
                                                <span class="aging-badge bucket-current">حالي</span>
                                            <?php endif; ?>
                                        </td>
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
