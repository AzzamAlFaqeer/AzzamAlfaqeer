<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

require_permission('reports');
$isAdmin = in_array((string) ($_SESSION['user_role'] ?? ''), ['admin', 'super_admin'], true);

$page_title = 'مركز التقارير';

$reportCards = [
    [
        'title' => 'تقرير الإيرادات',
        'description' => 'متابعة الفواتير والمقبوضات النقدية والشبكة وصافي التشغيل للفترة.',
        'icon' => 'fas fa-chart-line',
        'href' => 'daily.php',
        'print_href' => 'daily.php?print=1',
        'jasper_href' => 'jasper_report.php?type=daily',
        'badge' => 'تشغيلي',
    ],
    [
        'title' => 'الأرباح والخسائر',
        'description' => 'ملخص مالي يوضح الإيرادات والتكاليف والمصروفات وصافي الربح أو الخسارة.',
        'icon' => 'fas fa-sack-dollar',
        'href' => 'pnl.php',
        'print_href' => 'pnl.php?print=1',
        'jasper_href' => 'jasper_report.php?type=pnl',
        'badge' => 'مالي',
    ],
    [
        'title' => 'تقرير الذمم',
        'description' => 'عرض العملاء المدينين والفواتير الآجلة وأعمار الذمم بشكل واضح.',
        'icon' => 'fas fa-hand-holding-dollar',
        'href' => 'credit.php',
        'print_href' => 'credit.php?print=1',
        'badge' => 'تحصيل',
    ],
    [
        'title' => 'دفتر تحصيل العملاء',
        'description' => 'تقرير ageing للح العملاء مع تصنيف الأيام.',
        'icon' => 'fas fa-users',
        'href' => 'ar_ledger.php',
        'print_href' => 'ar_ledger.php?print=1',
        'badge' => 'تحصيل',
    ],
    [
        'title' => 'دفتر ذمم الموردين',
        'description' => 'تقرير ذمم الموردين مع أعمار الذمم.',
        'icon' => 'fas fa-truck',
        'href' => 'ap_ledger.php',
        'print_href' => 'ap_ledger.php?print=1',
        'badge' => 'تحصيل',
    ],
    [
        'title' => 'كشف الحساب',
        'description' => 'كشف تفصيلي لحركة العملاء والموردين مع إمكانية طباعة الحركة الكاملة.',
        'icon' => 'fas fa-file-lines',
        'href' => 'statements.php',
        'print_href' => 'statements.php?print=1',
        'badge' => 'تحليلي',
    ],
    [
        'title' => 'قيود اليومية',
        'description' => 'عرض القيود المحاسبية الأصلية والعكسية مع تفاصيل البنود لكل قيد.',
        'icon' => 'fas fa-book',
        'href' => 'journal.php',
        'print_href' => 'journal.php?print=1',
        'jasper_href' => 'jasper_report.php?type=journal',
        'badge' => 'محاسبي',
    ],
    [
        'title' => 'قيد يدوي',
        'description' => 'إدخال قيد يومية يدوي手工 ترحيل.',
        'icon' => 'fas fa-pen-to-square',
        'href' => 'manual_entry.php',
        'print_href' => 'manual_entry.php?print=1',
        'badge' => 'محاسبي',
    ],
    [
        'title' => 'دفتر الأستاذ',
        'description' => 'استعراض حركة كل حساب مع الرصيد الافتتاحي والحركة اليومية والرصيد الجاري.',
        'icon' => 'fas fa-book-open',
        'href' => 'ledger.php',
        'print_href' => 'ledger.php?print=1',
        'jasper_href' => 'jasper_report.php?type=ledger',
        'badge' => 'أستاذ',
    ],
    [
        'title' => 'دفتر الأستاذ العام',
        'description' => 'جميع الحسابات في صفحة واحدة مع أرصدتها.',
        'icon' => 'fas fa-books',
        'href' => 'general_ledger.php',
        'print_href' => 'general_ledger.php?print=1',
        'badge' => 'محاسبي',
    ],
    [
        'title' => 'ميزان المراجعة',
        'description' => 'عرض الأرصدة الافتتاحية والحركة والفروقات والأرصدة الختامية للحسابات.',
        'icon' => 'fas fa-scale-balanced',
        'href' => 'trial_balance.php',
        'print_href' => 'trial_balance.php?print=1',
        'jasper_href' => 'jasper_report.php?type=trial_balance',
        'badge' => 'مراجعة',
    ],
    [
        'title' => 'شجرة الحسابات',
        'description' => 'عرض دليل الحسابات بشكل منظم حسب طبيعة الحساب مع ربطه بالرصيد والحركة.',
        'icon' => 'fas fa-sitemap',
        'href' => 'chart_of_accounts.php',
        'print_href' => 'chart_of_accounts.php?print=1',
        'badge' => 'دليل',
    ],
[
        'title' => 'قائمة المركز المالي',
        'description' => 'عرض الأصول والخصوم وحقوق الملكية حتى تاريخ محدد مع نتيجة الأعمال ضمن حقوق الملكية.',
        'icon' => 'fas fa-building-columns',
        'href' => 'balance_sheet.php',
        'print_href' => 'balance_sheet.php?print=1',
        'jasper_href' => 'jasper_report.php?type=balance_sheet',
        'badge' => 'مالي',
    ],
    [
        'title' => 'الفترات المحاسبية',
        'description' => 'إدارة الفترات المحاسبية وإقفال نهاية الشهر.',
        'icon' => 'fas fa-calendar',
        'href' => 'periods.php',
        'badge' => 'محاسبي',
    ],
    [
        'title' => 'قائمة التدفقات النقدية',
        'description' => 'عرض الرصيد الافتتاحي والتدفقات الداخلة والخارجة وصافي الحركة النقدية.',
        'icon' => 'fas fa-money-bill-trend-up',
        'href' => 'cash_flow.php',
        'print_href' => 'cash_flow.php?print=1',
        'jasper_href' => 'jasper_report.php?type=cash_flow',
        'badge' => 'تدفقات',
    ],
    [
        'title' => 'الرواتب والعمولات',
        'description' => 'تحليل مستحقات الموظفين والعمولات والسلف وصافي المستحق لكل شهر.',
        'icon' => 'fas fa-money-check-dollar',
        'href' => 'payroll.php',
        'print_href' => 'payroll.php?print=1',
        'badge' => 'موظفون',
    ],
    [
        'title' => 'سجل التدقيق',
        'description' => 'مراجعة شاملة لكل العمليات مع المستخدم والطلب والمحتوى قبل وبعد التعديل.',
        'icon' => 'fas fa-user-shield',
        'href' => 'audit.php',
        'print_href' => 'audit.php?print=1',
        'badge' => 'مراجعة',
    ],
    [
        'title' => 'تقرير الأصول الثابتة',
        'description' => 'عرض ملخص الأصول الثابتة والتكلفة ومجمع الإهلاك والرصد الدفتري الحالي لكل أصل.',
        'icon' => 'fas fa-chart-column',
        'href' => 'fixed_assets.php',
        'print_href' => 'fixed_assets.php?print=1',
        'badge' => 'أصول',
    ],
];

if (!$isAdmin) {
    $reportCards = array_values(array_filter($reportCards, static function (array $card): bool {
        return !in_array($card['href'], ['journal.php', 'ledger.php', 'trial_balance.php', 'chart_of_accounts.php', 'balance_sheet.php'], true);
    }));
}

include '../../includes/header.php';
?>
<div class="container-fluid">
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h5 class="mb-1">لوحة التقارير</h5>
                    <div class="text-muted">وصول سريع إلى التقارير المالية والتشغيلية مع صفحات طباعة مستقلة لكل تقرير.</div>
                </div>
                <?php if ($isAdmin): ?>
                <a class="btn btn-outline-primary" href="journal.php">
                    <i class="fas fa-book"></i>
                    <span>فتح قيود اليومية</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <?php foreach ($reportCards as $card): ?>
            <div class="col-lg-4 col-md-6">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center" style="width:56px;height:56px;">
                                <i class="<?php echo htmlspecialchars($card['icon'], ENT_QUOTES, 'UTF-8'); ?> fs-4 text-primary"></i>
                            </div>
                            <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($card['badge'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <h5 class="mb-2"><?php echo htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8'); ?></h5>
                        <p class="text-muted flex-grow-1 mb-4"><?php echo htmlspecialchars($card['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <div class="d-flex gap-2 flex-wrap">
                            <a class="btn btn-primary" href="<?php echo htmlspecialchars($card['href'], ENT_QUOTES, 'UTF-8'); ?>">عرض التقرير</a>
                            <?php if (!empty($card['jasper_href'])): ?>
                            <a class="btn btn-outline-success" href="<?php echo htmlspecialchars($card['jasper_href'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank">طباعة</a>
                            <?php elseif (!empty($card['print_href'])): ?>
                            <a class="btn btn-outline-success" href="<?php echo htmlspecialchars($card['print_href'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank">طباعة</a>
                            <?php endif; ?>
                            <?php if (!empty($card['jasper_href']) && !empty($card['print_href'])): ?>
                            <a class="btn btn-outline-secondary" href="<?php echo htmlspecialchars($card['print_href'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank">طباعة تقليدي</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>


