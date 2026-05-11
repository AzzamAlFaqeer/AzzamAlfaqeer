<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

require_permission('reports');

$engine = strtolower(trim((string) ($_GET['engine'] ?? '')));
$report = trim((string) ($_GET['report'] ?? 'pnl'));
$preset = trim((string) ($_GET['preset'] ?? 'month'));
$date = trim((string) ($_GET['date'] ?? date('Y-m-d')));
$dateFrom = trim((string) ($_GET['date_from'] ?? date('Y-m-01')));
$dateTo = trim((string) ($_GET['date_to'] ?? date('Y-m-d')));

$engines = [
    'stimulsoft' => [
        'label' => 'Stimulsoft',
        'status' => 'غير مربوط بعد',
        'color' => 'primary',
    ],
    'telerik' => [
        'label' => 'Telerik Reporting',
        'status' => 'غير مربوط بعد',
        'color' => 'success',
    ],
    'fastreport' => [
        'label' => 'FastReport',
        'status' => 'غير مربوط بعد',
        'color' => 'warning',
    ],
    'pentaho' => [
        'label' => 'Pentaho Report Designer',
        'status' => 'غير مربوط بعد',
        'color' => 'dark',
    ],
];

if (!isset($engines[$engine])) {
    $engine = 'stimulsoft';
}

$engineInfo = $engines[$engine];
$page_title = 'تجربة محركات الطباعة - الأرباح والخسائر';
$jasperUrl = 'jasper_report.php?type=pnl'
    . '&preset=' . urlencode($preset)
    . '&date=' . urlencode($date)
    . '&date_from=' . urlencode($dateFrom)
    . '&date_to=' . urlencode($dateTo);

include '../../includes/header.php';
?>
<div class="container-fluid">
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h4 class="mb-1">تجربة محرك: <?php echo htmlspecialchars($engineInfo['label']); ?></h4>
                    <div class="text-muted">التقرير: الأرباح والخسائر | الحالة الحالية: <?php echo htmlspecialchars($engineInfo['status']); ?></div>
                </div>
                <span class="badge text-bg-<?php echo htmlspecialchars($engineInfo['color']); ?>"><?php echo htmlspecialchars($engineInfo['label']); ?></span>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <h6 class="mb-3">اختبار عملي الآن</h6>
            <p class="text-muted mb-3">
                هذا الزر يفتح النسخة المرجعية الحالية (Jasper PDF) بنفس فلاتر التقرير، حتى نقارن شكل ومحتوى كل محرك بنفس البيانات.
            </p>
            <a class="btn btn-primary" href="<?php echo htmlspecialchars($jasperUrl); ?>" target="_blank">فتح PDF المرجعي (Jasper)</a>
            <a class="btn btn-outline-secondary" href="pnl.php?preset=<?php echo urlencode($preset); ?>&date=<?php echo urlencode($date); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>">العودة لتقرير الأرباح والخسائر</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h6 class="mb-3">جاهزية الربط لهذا المحرك</h6>
            <ol class="mb-0">
                <li>تثبيت المحرك على السيرفر وربطه بـ PostgreSQL.</li>
                <li>إنشاء قالب تقرير P&L بنفس الحقول الحالية والفلاتر.</li>
                <li>توجيه زر الطباعة في `pnl.php` لهذا المحرك بدل Jasper.</li>
                <li>اعتماد النسخة الأفضل ثم تعميمها على بقية التقارير.</li>
            </ol>
        </div>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>
