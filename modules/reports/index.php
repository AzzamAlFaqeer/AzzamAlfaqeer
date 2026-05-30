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
        'theme' => 'revenue',
    ],
    [
        'title' => 'الأرباح والخسائر',
        'description' => 'ملخص مالي يوضح الإيرادات والتكاليف والمصروفات وصافي الربح أو الخسارة.',
        'icon' => 'fas fa-sack-dollar',
        'href' => 'pnl.php',
        'print_href' => 'pnl.php?print=1',
        'jasper_href' => 'jasper_report.php?type=pnl',
        'badge' => 'مالي',
        'theme' => 'profit',
    ],
    [
        'title' => 'تقرير الذمم',
        'description' => 'عرض العملاء المدينين والفواتير الآجلة وأعمار الذمم بشكل واضح.',
        'icon' => 'fas fa-hand-holding-dollar',
        'href' => 'credit.php',
        'print_href' => 'credit.php?print=1',
        'badge' => 'تحصيل',
        'theme' => 'credit',
    ],
    [
        'title' => 'دفتر تحصيل العملاء',
        'description' => 'تقرير أعمار الذمم للعملاء مع توزيع واضح حسب فترات الاستحقاق.',
        'icon' => 'fas fa-users',
        'href' => 'ar_ledger.php',
        'print_href' => 'ar_ledger.php?print=1',
        'badge' => 'تحصيل',
        'theme' => 'ar',
    ],
    [
        'title' => 'دفتر ذمم الموردين',
        'description' => 'تقرير ذمم الموردين مع أعمار الذمم.',
        'icon' => 'fas fa-truck',
        'href' => 'ap_ledger.php',
        'print_href' => 'ap_ledger.php?print=1',
        'badge' => 'تحصيل',
        'theme' => 'ap',
    ],
    [
        'title' => 'كشف الحساب',
        'description' => 'كشف تفصيلي لحركة العملاء والموردين مع إمكانية طباعة الحركة الكاملة.',
        'icon' => 'fas fa-file-lines',
        'href' => 'statements.php',
        'print_href' => 'statements.php?print=1',
        'badge' => 'تحليلي',
        'theme' => 'statement',
    ],
    [
        'title' => 'قيود اليومية',
        'description' => 'عرض القيود المحاسبية الأصلية والعكسية مع تفاصيل البنود لكل قيد.',
        'icon' => 'fas fa-book',
        'href' => 'journal.php',
        'print_href' => 'journal.php?print=1',
        'jasper_href' => 'jasper_report.php?type=journal',
        'badge' => 'محاسبي',
        'theme' => 'journal',
    ],
    [
        'title' => 'قيد يدوي',
        'description' => 'إدخال وترحيل قيد يومية يدوي للحالات الاستثنائية والتسويات المحاسبية.',
        'icon' => 'fas fa-pen-to-square',
        'href' => 'manual_entry.php',
        'print_href' => 'manual_entry.php?print=1',
        'badge' => 'محاسبي',
        'theme' => 'manual',
    ],
    [
        'title' => 'دفتر الأستاذ',
        'description' => 'استعراض حركة كل حساب مع الرصيد الافتتاحي والحركة اليومية والرصيد الجاري.',
        'icon' => 'fas fa-book-open',
        'href' => 'ledger.php',
        'print_href' => 'ledger.php?print=1',
        'jasper_href' => 'jasper_report.php?type=ledger',
        'badge' => 'أستاذ',
        'theme' => 'ledger',
    ],
    [
        'title' => 'دفتر الأستاذ العام',
        'description' => 'جميع الحسابات في صفحة واحدة مع أرصدتها.',
        'icon' => 'fas fa-books',
        'href' => 'general_ledger.php',
        'print_href' => 'general_ledger.php?print=1',
        'badge' => 'محاسبي',
        'theme' => 'gl',
    ],
    [
        'title' => 'ميزان المراجعة',
        'description' => 'عرض الأرصدة الافتتاحية والحركة والفروقات والأرصدة الختامية للحسابات.',
        'icon' => 'fas fa-scale-balanced',
        'href' => 'trial_balance.php',
        'print_href' => 'trial_balance.php?print=1',
        'jasper_href' => 'jasper_report.php?type=trial_balance',
        'badge' => 'مراجعة',
        'theme' => 'trial',
    ],
    [
        'title' => 'شجرة الحسابات',
        'description' => 'عرض دليل الحسابات بشكل منظم حسب طبيعة الحساب مع ربطه بالرصيد والحركة.',
        'icon' => 'fas fa-sitemap',
        'href' => 'chart_of_accounts.php',
        'print_href' => 'chart_of_accounts.php?print=1',
        'badge' => 'دليل',
        'theme' => 'coa',
    ],
    [
        'title' => 'قائمة المركز المالي',
        'description' => 'عرض الأصول والخصوم وحقوق الملكية حتى تاريخ محدد مع نتيجة الأعمال ضمن حقوق الملكية.',
        'icon' => 'fas fa-building-columns',
        'href' => 'balance_sheet.php',
        'print_href' => 'balance_sheet.php?print=1',
        'jasper_href' => 'jasper_report.php?type=balance_sheet',
        'badge' => 'مالي',
        'theme' => 'balance',
    ],
    [
        'title' => 'الفترات المحاسبية',
        'description' => 'إدارة الفترات المحاسبية وإقفال نهاية الشهر.',
        'icon' => 'fas fa-calendar',
        'href' => 'periods.php',
        'badge' => 'محاسبي',
        'theme' => 'periods',
    ],
    [
        'title' => 'قائمة التدفقات النقدية',
        'description' => 'عرض الرصيد الافتتاحي والتدفقات الداخلة والخارجة وصافي الحركة النقدية.',
        'icon' => 'fas fa-money-bill-trend-up',
        'href' => 'cash_flow.php',
        'print_href' => 'cash_flow.php?print=1',
        'jasper_href' => 'jasper_report.php?type=cash_flow',
        'badge' => 'تدفقات',
        'theme' => 'cashflow',
    ],
    [
        'title' => 'الرواتب والعمولات',
        'description' => 'تحليل مستحقات الموظفين والعمولات والسلف وصافي المستحق لكل شهر.',
        'icon' => 'fas fa-money-check-dollar',
        'href' => 'payroll.php',
        'print_href' => 'payroll.php?print=1',
        'badge' => 'موظفون',
        'theme' => 'payroll',
    ],
    [
        'title' => 'سجل التدقيق',
        'description' => 'مراجعة شاملة لكل العمليات مع المستخدم والطلب والمحتوى قبل وبعد التعديل.',
        'icon' => 'fas fa-user-shield',
        'href' => 'audit.php',
        'print_href' => 'audit.php?print=1',
        'badge' => 'مراجعة',
        'theme' => 'audit',
    ],
    [
        'title' => 'تقرير الأصول الثابتة',
        'description' => 'عرض ملخص الأصول الثابتة والتكلفة ومجمع الإهلاك والرصد الدفتري الحالي لكل أصل.',
        'icon' => 'fas fa-chart-column',
        'href' => 'fixed_assets.php',
        'print_href' => 'fixed_assets.php?print=1',
        'badge' => 'أصول',
        'theme' => 'assets',
    ],
];

if (!$isAdmin) {
    $reportCards = array_values(array_filter($reportCards, static function (array $card): bool {
        return !in_array($card['href'], ['journal.php', 'ledger.php', 'trial_balance.php', 'chart_of_accounts.php', 'balance_sheet.php'], true);
    }));
}

$reportCount = count($reportCards);
$printableCount = count(array_filter($reportCards, static fn(array $card): bool => !empty($card['print_href']) || !empty($card['jasper_href'])));
$jasperCount = count(array_filter($reportCards, static fn(array $card): bool => !empty($card['jasper_href'])));
$categoryCounts = [];

foreach ($reportCards as $card) {
    $badge = (string) ($card['badge'] ?? 'أخرى');
    $categoryCounts[$badge] = ($categoryCounts[$badge] ?? 0) + 1;
}

include '../../includes/header.php';
?>
<style>
    .reports-hub-page {
        display: grid;
        gap: 24px;
    }

    .reports-hub-hero__side {
        display: grid;
        gap: 12px;
        position: relative;
    }

    .reports-hub-hero__note {
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.14);
        border-radius: var(--radius-sm);
        padding: 16px 18px;
        backdrop-filter: blur(6px);
    }

    .reports-hub-hero__note-label {
        color: rgba(255, 255, 255, 0.7);
        font-size: 0.82rem;
        margin-bottom: 6px;
    }

    .reports-hub-hero__note-value {
        font-size: 1.35rem;
        font-weight: 800;
        font-family: var(--font-heading);
        margin-bottom: 4px;
    }

    .reports-hub-hero__note-copy {
        color: rgba(255, 255, 255, 0.78);
        font-size: 0.84rem;
        line-height: 1.6;
    }

    .reports-hub-toolbar {
        background: linear-gradient(180deg, rgba(255,255,255,0.98), rgba(248,250,252,0.98));
        border: 1px solid var(--line);
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-sm);
        padding: 18px 20px;
        display: grid;
        gap: 16px;
    }

    .reports-hub-toolbar__top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .reports-hub-toolbar__title {
        margin: 0;
        font-size: 1rem;
        font-weight: 800;
        color: var(--text);
    }

    .reports-hub-toolbar__copy {
        color: var(--text-secondary);
        font-size: 0.88rem;
        margin-top: 4px;
    }

    .reports-hub-search {
        position: relative;
        max-width: 380px;
        width: 100%;
    }

    .reports-hub-search i {
        position: absolute;
        right: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-muted);
    }

    .reports-hub-search input {
        width: 100%;
        border: 1px solid var(--line);
        border-radius: 999px;
        background: #fff;
        padding: 12px 18px 12px 42px;
        color: var(--text);
        font-size: 0.92rem;
        transition: border-color .18s ease, box-shadow .18s ease;
    }

    .reports-hub-search input:focus {
        outline: none;
        border-color: var(--primary-light);
        box-shadow: 0 0 0 4px rgba(90, 109, 181, 0.12);
    }

    .reports-hub-filters {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .reports-hub-filter {
        border: 1px solid var(--line);
        background: #fff;
        color: var(--text-secondary);
        border-radius: 999px;
        padding: 9px 14px;
        font-size: 0.82rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all .18s ease;
    }

    .reports-hub-filter:hover,
    .reports-hub-filter.is-active {
        color: var(--primary);
        border-color: rgba(90, 109, 181, 0.25);
        background: rgba(90, 109, 181, 0.08);
    }

    .reports-hub-filter-count {
        min-width: 24px;
        height: 24px;
        padding: 0 8px;
        border-radius: 999px;
        background: rgba(90, 109, 181, 0.12);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 0.76rem;
        font-weight: 800;
    }

    .reports-hub-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
        gap: 18px;
    }

    .reports-hub-card {
        position: relative;
        background: linear-gradient(180deg, rgba(255,255,255,0.98), rgba(248,250,252,0.98));
        border: 1px solid rgba(148, 163, 184, 0.16);
        border-radius: 24px;
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.06);
        padding: 20px;
        display: grid;
        gap: 16px;
        min-height: 260px;
        overflow: hidden;
        transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease;
    }

    .reports-hub-card::before {
        content: '';
        position: absolute;
        inset: 0 0 auto 0;
        height: 5px;
        background: var(--report-accent, var(--primary-gradient));
    }

    .reports-hub-card:hover {
        transform: translateY(-4px);
        border-color: rgba(90, 109, 181, 0.24);
        box-shadow: 0 22px 50px rgba(15, 23, 42, 0.11);
    }

    .reports-hub-card__header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
    }

    .reports-hub-card__icon {
        width: 58px;
        height: 58px;
        border-radius: 18px;
        background: var(--report-accent, var(--primary-gradient));
        color: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
        box-shadow: 0 14px 28px rgba(90, 109, 181, 0.22);
        flex-shrink: 0;
    }

    .reports-hub-card__badge {
        background: rgba(15, 23, 42, 0.04);
        border: 1px solid rgba(148, 163, 184, 0.18);
        color: var(--text-secondary);
        border-radius: 999px;
        padding: 6px 12px;
        font-size: 0.78rem;
        font-weight: 800;
    }

    .reports-hub-card__title {
        margin: 0;
        font-size: 1.06rem;
        font-weight: 800;
        color: var(--text);
        line-height: 1.55;
    }

    .reports-hub-card__description {
        margin: 0;
        color: var(--text-secondary);
        font-size: 0.9rem;
        line-height: 1.8;
        min-height: 58px;
    }

    .reports-hub-card__meta {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .reports-hub-meta-chip {
        border-radius: 999px;
        background: rgba(90, 109, 181, 0.08);
        color: var(--primary);
        font-size: 0.76rem;
        font-weight: 700;
        padding: 6px 10px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .reports-hub-card__actions {
        margin-top: auto;
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .reports-hub-card__actions .btn {
        border-radius: 14px;
        font-weight: 700;
        padding: 10px 14px;
    }

    .reports-hub-empty {
        display: none;
        border: 1px dashed rgba(148, 163, 184, 0.35);
        border-radius: 24px;
        padding: 38px 24px;
        text-align: center;
        background: rgba(255, 255, 255, 0.88);
        color: var(--text-secondary);
    }

    .reports-hub-empty i {
        display: inline-flex;
        width: 68px;
        height: 68px;
        border-radius: 20px;
        align-items: center;
        justify-content: center;
        background: rgba(90, 109, 181, 0.08);
        color: var(--primary);
        font-size: 1.4rem;
        margin-bottom: 14px;
    }

    .reports-hub-card[data-hidden="true"] {
        display: none;
    }

    @media (max-width: 992px) {
        .dashboard-hero {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 768px) {
        .reports-hub-toolbar,
        .reports-hub-card {
            border-radius: 20px;
        }

        .reports-hub-card {
            min-height: auto;
        }

        .reports-hub-card__actions .btn {
            flex: 1 1 100%;
        }
    }
</style>

<div class="container-fluid reports-hub-page">
    <section class="dashboard-hero">
        <div class="dashboard-hero__content">
            <span class="dashboard-chip">مركز تقارير احترافي</span>
            <h2>اتخذ قرارك من شاشة واحدة تجمع التقارير التشغيلية والمالية والمحاسبية</h2>
            <p>تمت إعادة تصميم مركز التقارير ليكون أسرع في الوصول وأوضح في الاستخدام اليومي، مع بطاقات غنية بالإجراءات، وإمكانية تصفية حسب النوع، والانتقال المباشر إلى العرض أو الطباعة من نفس المكان.</p>
            <div class="dashboard-hero__metrics">
                <div class="hero-metric">
                    <span>إجمالي التقارير</span>
                    <strong><?php echo $reportCount; ?></strong>
                </div>
                <div class="hero-metric">
                    <span>تقارير قابلة للطباعة</span>
                    <strong><?php echo $printableCount; ?></strong>
                </div>
                <div class="hero-metric">
                    <span>تقارير PDF المعتمدة</span>
                    <strong><?php echo $jasperCount; ?></strong>
                </div>
            </div>
        </div>
        <div class="reports-hub-hero__side">
            <div class="reports-hub-hero__note">
                <div class="reports-hub-hero__note-label">مستوى الوصول الحالي</div>
                <div class="reports-hub-hero__note-value"><?php echo $isAdmin ? 'إداري كامل' : 'تشغيلي'; ?></div>
                <div class="reports-hub-hero__note-copy"><?php echo $isAdmin ? 'يمكنك الوصول إلى التقارير المالية التفصيلية وقيود اليومية ودفاتر الأستاذ.' : 'تم إظهار التقارير المناسبة لدورك مع إخفاء التقارير المحاسبية الحساسة.'; ?></div>
            </div>
            <div class="reports-hub-hero__note">
                <div class="reports-hub-hero__note-label">أكثر فئة حضورًا</div>
                <div class="reports-hub-hero__note-value"><?php echo htmlspecialchars((string) array_key_first($categoryCounts), ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="reports-hub-hero__note-copy">يمكنك استخدام البحث أو أزرار الفئات لتقليل وقت الوصول للتقرير المطلوب أثناء العمل اليومي.</div>
            </div>
        </div>
    </section>

    <section class="reports-hub-toolbar">
        <div class="reports-hub-toolbar__top">
            <div>
                <h3 class="reports-hub-toolbar__title">استعراض التقارير</h3>
                <div class="reports-hub-toolbar__copy">ابحث باسم التقرير أو وصفه، أو صفِّ البطاقات حسب نوعها لتصل بسرعة إلى ما تحتاجه.</div>
            </div>
            <div class="reports-hub-search">
                <i class="fas fa-search"></i>
                <input type="search" id="reportSearchInput" placeholder="ابحث عن تقرير، مثل: دفتر الأستاذ أو التدفقات النقدية">
            </div>
        </div>

        <div class="reports-hub-filters" id="reportFilters">
            <button type="button" class="reports-hub-filter is-active" data-filter="all">
                <span>الكل</span>
                <span class="reports-hub-filter-count"><?php echo $reportCount; ?></span>
            </button>
            <?php foreach ($categoryCounts as $category => $count): ?>
                <button type="button" class="reports-hub-filter" data-filter="<?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>">
                    <span><?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="reports-hub-filter-count"><?php echo $count; ?></span>
                </button>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="reports-hub-grid" id="reportsHubGrid">
        <?php foreach ($reportCards as $card): ?>
            <?php
            $cardTheme = preg_replace('/[^a-z0-9_-]/i', '', (string) ($card['theme'] ?? 'gl'));
            $cardBadge = (string) ($card['badge'] ?? 'أخرى');
            $searchIndex = mb_strtolower(($card['title'] ?? '') . ' ' . ($card['description'] ?? '') . ' ' . $cardBadge, 'UTF-8');
            $preferredPrintHref = (string) ($card['jasper_href'] ?? $card['print_href'] ?? '');
            ?>
            <article
                class="reports-hub-card"
                data-category="<?php echo htmlspecialchars($cardBadge, ENT_QUOTES, 'UTF-8'); ?>"
                data-search="<?php echo htmlspecialchars($searchIndex, ENT_QUOTES, 'UTF-8'); ?>"
                style="--report-accent: var(--primary-gradient);"
            >
                <div class="reports-hub-card__header">
                    <div class="reports-hub-card__icon report-card--<?php echo htmlspecialchars($cardTheme, ENT_QUOTES, 'UTF-8'); ?> report-card__icon">
                        <i class="<?php echo htmlspecialchars($card['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                    </div>
                    <span class="reports-hub-card__badge"><?php echo htmlspecialchars($cardBadge, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>

                <div>
                    <h4 class="reports-hub-card__title"><?php echo htmlspecialchars((string) $card['title'], ENT_QUOTES, 'UTF-8'); ?></h4>
                </div>

                <p class="reports-hub-card__description"><?php echo htmlspecialchars((string) $card['description'], ENT_QUOTES, 'UTF-8'); ?></p>

                <div class="reports-hub-card__meta">
                    <span class="reports-hub-meta-chip"><i class="fas fa-eye"></i>عرض مباشر</span>
                    <?php if (!empty($card['jasper_href'])): ?>
                        <span class="reports-hub-meta-chip"><i class="fas fa-file-pdf"></i>PDF معتمد</span>
                    <?php elseif (!empty($card['print_href'])): ?>
                        <span class="reports-hub-meta-chip"><i class="fas fa-print"></i>طباعة مباشرة</span>
                    <?php endif; ?>
                    <?php if ($isAdmin && in_array($card['href'], ['journal.php', 'ledger.php', 'trial_balance.php', 'chart_of_accounts.php', 'balance_sheet.php'], true)): ?>
                        <span class="reports-hub-meta-chip"><i class="fas fa-shield-halved"></i>إداري</span>
                    <?php endif; ?>
                </div>

                <div class="reports-hub-card__actions">
                    <a class="btn btn-primary ripple" href="<?php echo htmlspecialchars((string) $card['href'], ENT_QUOTES, 'UTF-8'); ?>">
                        <i class="fas fa-arrow-left-long"></i>
                        <span>فتح التقرير</span>
                    </a>
                    <?php if ($preferredPrintHref !== ''): ?>
                        <a class="btn btn-outline-success ripple" href="<?php echo htmlspecialchars($preferredPrintHref, ENT_QUOTES, 'UTF-8'); ?>" target="_blank">
                            <i class="fas fa-print"></i>
                            <span>طباعة</span>
                        </a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </section>

    <div class="reports-hub-empty" id="reportsHubEmpty">
        <i class="fas fa-folder-open"></i>
        <h4 class="mb-2">لا توجد نتائج مطابقة</h4>
        <p class="mb-0">جرّب كلمة بحث أخرى أو أعد التصفية لعرض بقية التقارير المتاحة.</p>
    </div>
</div>

<script>
    (function () {
        const searchInput = document.getElementById('reportSearchInput');
        const filterButtons = Array.from(document.querySelectorAll('#reportFilters .reports-hub-filter'));
        const cards = Array.from(document.querySelectorAll('#reportsHubGrid .reports-hub-card'));
        const emptyState = document.getElementById('reportsHubEmpty');
        let activeFilter = 'all';

        function normalize(value) {
            return (value || '').toString().trim().toLowerCase();
        }

        function refreshCards() {
            const query = normalize(searchInput ? searchInput.value : '');
            let visibleCount = 0;

            cards.forEach((card) => {
                const cardCategory = normalize(card.getAttribute('data-category'));
                const cardSearch = normalize(card.getAttribute('data-search'));
                const matchesFilter = activeFilter === 'all' || cardCategory === normalize(activeFilter);
                const matchesSearch = query === '' || cardSearch.includes(query);
                const isVisible = matchesFilter && matchesSearch;

                card.dataset.hidden = isVisible ? 'false' : 'true';
                if (isVisible) {
                    visibleCount += 1;
                }
            });

            if (emptyState) {
                emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
            }
        }

        filterButtons.forEach((button) => {
            button.addEventListener('click', function () {
                activeFilter = this.getAttribute('data-filter') || 'all';
                filterButtons.forEach((item) => item.classList.remove('is-active'));
                this.classList.add('is-active');
                refreshCards();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', refreshCards);
        }

        refreshCards();
    })();
</script>
<?php include '../../includes/footer.php'; ?>


