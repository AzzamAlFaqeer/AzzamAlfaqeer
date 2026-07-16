<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/report_print.php';

require_admin();

$page_title = 'دفتر الأستاذ العام';
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$isPrintMode = is_report_print_mode();
$tenantId = current_tenant_id();

try {
    $accountsSql = "SELECT id, account_code, account_name, account_type FROM accounts WHERE COALESCE(is_active, 1) = 1";
    $accountsParams = [];
    if (table_has_tenant($pdo, 'accounts')) { $accountsSql .= " AND tenant_id = ?"; $accountsParams[] = $tenantId; }
    $accountsSql .= " ORDER BY account_code ASC";
    $accountsStmt = $pdo->prepare($accountsSql);
    $accountsStmt->execute($accountsParams);
    $accounts = $accountsStmt->fetchAll();
    
    $accountData = [];
    foreach ($accounts as $acc) {
        $accountId = $acc['id'];
        
        $openingSql = "SELECT COALESCE(SUM(jel.debit - jel.credit), 0) AS opening_balance 
            FROM journal_entry_lines jel 
            INNER JOIN journal_entries je ON je.id = jel.journal_entry_id 
            WHERE jel.account_id = ? AND DATE(je.entry_date) < ?";
        $openingParams = [$accountId, $dateFrom];
        if (table_has_tenant($pdo, 'journal_entry_lines')) { $openingSql .= " AND jel.tenant_id = ?"; $openingParams[] = $tenantId; }
        
        $openingStmt = $pdo->prepare($openingSql);
        $openingStmt->execute($openingParams);
        $openingBalance = (float) ($openingStmt->fetch()['opening_balance'] ?? 0);
        
        $periodSql = "SELECT COALESCE(SUM(jel.debit), 0) AS period_debit, COALESCE(SUM(jel.credit), 0) AS period_credit 
            FROM journal_entry_lines jel 
            INNER JOIN journal_entries je ON je.id = jel.journal_entry_id 
            WHERE jel.account_id = ? AND DATE(je.entry_date) BETWEEN ? AND ?";
        $periodParams = [$accountId, $dateFrom, $dateTo];
        if (table_has_tenant($pdo, 'journal_entry_lines')) { $periodSql .= " AND jel.tenant_id = ?"; $periodParams[] = $tenantId; }
        
        $periodStmt = $pdo->prepare($periodSql);
        $periodStmt->execute($periodParams);
        $period = $periodStmt->fetch();
        $periodDebit = (float) ($period['period_debit'] ?? 0);
        $periodCredit = (float) ($period['period_credit'] ?? 0);
        
        $closingBalance = $openingBalance + $periodDebit - $periodCredit;
        
        if (abs($openingBalance) > 0.01 || abs($periodDebit) > 0.01 || abs($periodCredit) > 0.01 || abs($closingBalance) > 0.01) {
            $accountData[] = [
                'id' => $accountId,
                'code' => $acc['account_code'],
                'name' => $acc['account_name'],
                'type' => $acc['account_type'],
                'opening' => $openingBalance,
                'debit' => $periodDebit,
                'credit' => $periodCredit,
                'closing' => $closingBalance,
            ];
        }
    }
    
    $summary = [
        'total_opening' => array_sum(array_column($accountData, 'opening')),
        'total_debit' => array_sum(array_column($accountData, 'debit')),
        'total_credit' => array_sum(array_column($accountData, 'credit')),
        'total_closing' => array_sum(array_column($accountData, 'closing')),
    ];
    
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f5f5f5; }
        @media print { .no-print { display: none; } }
        .account-header { background: #e9ecef; font-weight: bold; }
        .total-row { font-weight: bold; background: #dee2e6; }
    </style>
</head>
<body>
    <?php if (!$isPrintMode) include '../../includes/header.php'; ?>
    
    <div class="container py-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center no-print">
                <h5 class="mb-0"><i class="fas fa-book-open me-2"></i><?php echo $page_title; ?></h5>
                <div>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['print' => '1'])); ?>" class="btn btn-sm btn-outline-light" target="_blank"><i class="fas fa-print"></i> طباعة</a>
                    <a href="index.php" class="btn btn-sm btn-outline-light">رجوع</a>
                </div>
            </div>
            <div class="card-header bg-primary text-white" <?php if (!$isPrintMode) echo 'style="display:none;"'; ?>>
                <h5 class="mb-0"><?php echo $page_title; ?></h5>
                <div class="small">الفترة: <?php echo htmlspecialchars($dateFrom); ?> - <?php echo htmlspecialchars($dateTo); ?></div>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php else: ?>
                    <form method="GET" class="row g-3 mb-4 no-print">
                        <div class="col-md-3">
                            <label class="form-label">من</label>
                            <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($dateFrom); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">إلى</label>
                            <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($dateTo); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary w-100">عرض</button>
                        </div>
                    </form>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>الكود</th>
                                    <th>اسم الحساب</th>
                                    <th>النوع</th>
                                    <th class="text-end">الرصيد الافتتاحي</th>
                                    <th class="text-end">مدين الفترة</th>
                                    <th class="text-end">دائن الفترة</th>
                                    <th class="text-end">الرصيد الختامي</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($accountData as $acc): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($acc['code']); ?></td>
                                        <td><?php echo htmlspecialchars($acc['name']); ?></td>
                                        <td><?php echo htmlspecialchars($acc['type']); ?></td>
                                        <td class="text-end"><?php echo format_amount((float) $acc['opening']); ?></td>
                                        <td class="text-end"><?php echo format_amount((float) $acc['debit']); ?></td>
                                        <td class="text-end"><?php echo format_amount((float) $acc['credit']); ?></td>
                                        <td class="text-end fw-bold"><?php echo format_amount((float) $acc['closing']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr class="total-row">
                                    <td colspan="3" class="text-end">الإجمالي</td>
                                    <td class="text-end"><?php echo format_amount((float) $summary['total_opening']); ?></td>
                                    <td class="text-end"><?php echo format_amount((float) $summary['total_debit']); ?></td>
                                    <td class="text-end"><?php echo format_amount((float) $summary['total_credit']); ?></td>
                                    <td class="text-end"><?php echo format_amount((float) $summary['total_closing']); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="alert <?php echo abs($summary['total_debit'] - $summary['total_credit']) < 0.01 ? 'alert-success' : 'alert-warning'; ?> mt-3 no-print">
                        <?php if (abs($summary['total_debit'] - $summary['total_credit']) < 0.01): ?>
                            <i class="fas fa-check-circle"></i> ميزان المراجعة متزن
                        <?php else: ?>
                            <i class="fas fa-exclamation-triangle"></i> فرق: <?php echo format_amount((float) ($summary['total_debit'] - $summary['total_credit'])); ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php if (!$isPrintMode) include '../../includes/footer.php'; ?>
</body>
</html>
