<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/report_print.php';

require_login();

$isPrintMode = is_report_print_mode();

$page_title = 'دليل النظام';

$highlights = [
    ['label' => 'الوحدات الأساسية', 'value' => 'الفواتير، العملاء، المشتريات، التقارير'],
    ['label' => 'المزايا الإدارية', 'value' => 'صلاحيات، فترات محاسبية، إقفال سنوي'],
    ['label' => 'الواجهة الحديثة', 'value' => 'وضع ليلي، تنقل ذكي، إشعارات محسنة'],
];

$quickLinks = [
    [
        'label' => 'ابدأ بالمبيعات',
        'desc' => 'نقطة البيع والفواتير اليومية',
        'href' => '/car_detailing_system/modules/invoices/pos.php',
        'icon' => 'fas fa-cash-register',
        'tone' => 'success',
    ],
    [
        'label' => 'راجع التقارير',
        'desc' => 'مركز التقارير والفلاتر والطباعة',
        'href' => '/car_detailing_system/modules/reports/index.php',
        'icon' => 'fas fa-chart-line',
        'tone' => 'info',
    ],
    [
        'label' => 'اضبط الفترات',
        'desc' => 'فتح وإغلاق ومزامنة الفترات المالية',
        'href' => '/car_detailing_system/modules/settings/financial_periods.php',
        'icon' => 'fas fa-calendar-check',
        'tone' => 'warning',
    ],
    [
        'label' => 'إدارة المستخدمين',
        'desc' => 'الصلاحيات والتدقيق والوصول',
        'href' => '/car_detailing_system/modules/users/index.php',
        'icon' => 'fas fa-user-shield',
        'tone' => 'purple',
    ],
];

$sections = [
    [
        'title' => 'نظرة عامة',
        'icon' => 'fas fa-compass',
        'items' => [
            'النظام مخصص لإدارة محل التلميع والتفصيل والمحاسبة اليومية من شاشة واحدة بواجهة عربية حديثة.',
            'يدعم التشغيل اليومي للمؤسسة من نقطة البيع حتى التقارير والإقفال السنوي دون الحاجة للتنقل بين أنظمة متعددة.',
            'كل حركة تشغيلية أو مالية مهمة ترتبط بقيود يومية وسجلات متابعة لتسهيل المراجعة والتدقيق.',
        ],
    ],
    [
        'title' => 'المبيعات والعملاء',
        'icon' => 'fas fa-file-invoice',
        'items' => [
            'من نقطة البيع أو شاشة الفواتير يمكن تسجيل خدمات ومنتجات مع السيارة وطريقة الدفع والملاحظات والموظف المنفذ.',
            'يمكن ربط العميل بأكثر من سيارة مع متابعة الزيارات السابقة والذمم المتبقية وسجل الفواتير.',
            'أي مبلغ غير مسدد بالكامل يظهر كذمة ويمكن تحصيله لاحقًا من شاشة الفاتورة أو كشف الحساب أو سندات القبض.',
            'طباعة الفواتير تعتمد الآن على مسار PDF المعتمد الافتراضي لتقديم نسخة أوضح وأكثر موثوقية.',
        ],
        'links' => [
            ['label' => 'نقطة البيع', 'href' => '/car_detailing_system/modules/invoices/pos.php'],
            ['label' => 'الفواتير', 'href' => '/car_detailing_system/modules/invoices/index.php'],
            ['label' => 'إدارة العملاء', 'href' => '/car_detailing_system/modules/customers/index.php'],
            ['label' => 'إعدادات المؤسسة', 'href' => '/car_detailing_system/modules/settings/institution.php'],
        ],
    ],
    [
        'title' => 'المشتريات والمخزون',
        'icon' => 'fas fa-boxes',
        'items' => [
            'المشتريات من الموردين تضيف الكميات إلى المخزون وتثبت التكلفة والذمم المرتبطة بالمورد.',
            'الصرف المخزني يسجل المواد المستخدمة تشغيليًا لتتبع الاستهلاك الفعلي وليس فقط الرصيد النظري.',
            'النظام يدعم الحد الأدنى للمخزون والتنبيهات والبحث السريع داخل الأصناف والتقارير المرتبطة بها.',
            'يمكن متابعة المنتجات والمخزون والحركات عبر تقارير تشغيلية وطباعة خاصة عند الحاجة.',
        ],
        'links' => [
            ['label' => 'إضافة مشتريات', 'href' => '/car_detailing_system/modules/purchases/index.php'],
            ['label' => 'فواتير الشراء', 'href' => '/car_detailing_system/modules/purchases/list.php'],
            ['label' => 'المنتجات', 'href' => '/car_detailing_system/modules/products/index.php'],
            ['label' => 'الصرف المخزني', 'href' => '/car_detailing_system/modules/products/issues.php'],
        ],
    ],
    [
        'title' => 'المصروفات والتحويلات',
        'icon' => 'fas fa-receipt',
        'items' => [
            'يمكن تسجيل المصروفات التشغيلية مع التصنيف والبيان وطريقة الدفع والربط المحاسبي المناسب.',
            'التحويلات الداخلية مثل توريد الكاش للشبكة تسجل كحركة مالية داخلية لا كمصروف تشغيلي.',
            'عند الإلغاء أو العكس المحاسبي يحتفظ النظام بالسجل الأصلي ويضيف قيدًا عكسيًا بدل الحذف المباشر.',
        ],
        'links' => [
            ['label' => 'المصروفات', 'href' => '/car_detailing_system/modules/expenses/index.php'],
            ['label' => 'توريد الكاش للشبكة', 'href' => '/car_detailing_system/modules/expenses/transfers.php'],
        ],
    ],
    [
        'title' => 'الموظفون والرواتب',
        'icon' => 'fas fa-user-tie',
        'items' => [
            'إدارة الموظفين تشمل البيانات الأساسية والوظيفية والراتب والعمولات والحالة التشغيلية.',
            'يمكن تسجيل السلف والغرامات والخصومات والتسويات قبل صرف الراتب لتنعكس تلقائيًا في الاستحقاق.',
            'شاشات صرف الرواتب وتقارير الرواتب تدعم نسخة طباعة عادية ونسخة مختصرة حسب الحاجة التشغيلية.',
        ],
        'links' => [
            ['label' => 'إدارة الموظفين', 'href' => '/car_detailing_system/modules/employees/index.php'],
            ['label' => 'السلف والغرامات', 'href' => '/car_detailing_system/modules/employees/adjustments.php'],
            ['label' => 'صرف الرواتب', 'href' => '/car_detailing_system/modules/employees/payroll.php'],
        ],
    ],
    [
        'title' => 'التقارير والتحليل',
        'icon' => 'fas fa-chart-column',
        'items' => [
            'مركز التقارير يجمع الإيرادات والأرباح والخسائر والذمم وكشوف الحساب والرواتب وقيود اليومية والميزانيات.',
            'واجهة مركز التقارير الحديثة تدعم البحث والفلاتر والوصول السريع لكل تقرير مع زر طباعة موحد وموثوق.',
            'التقارير المحاسبية تشمل دفتر الأستاذ، ميزان المراجعة، المركز المالي، التدفقات النقدية، وسجل التدقيق.',
            'قيود اليومية توضح القيد الأصلي والعكسي وتفاصيل الحسابات المدينة والدائنة ومرجع كل حركة.',
        ],
        'links' => [
            ['label' => 'مركز التقارير', 'href' => '/car_detailing_system/modules/reports/index.php'],
            ['label' => 'قيود اليومية', 'href' => '/car_detailing_system/modules/reports/journal.php'],
            ['label' => 'الفترات المحاسبية', 'href' => '/car_detailing_system/modules/reports/periods.php'],
            ['label' => 'كشوف الحساب', 'href' => '/car_detailing_system/modules/customers/statements.php'],
        ],
    ],
    [
        'title' => 'المحاسبة والفترات المالية',
        'icon' => 'fas fa-calendar-check',
        'items' => [
            'النظام يدعم تعريف السنة المالية وبداية السنة ونوع الفترات المحاسبية: شهرية أو ربع سنوية أو نصف سنوية أو سنوية.',
            'يمكن إنشاء الفترات وفتحها وإغلاقها وإعادة مزامنتها من شاشة الفترات المحاسبية حسب سياسة المؤسسة.',
            'الإقفال السنوي متكامل مع ترحيل الأرصدة الافتتاحية وتثبيت الأقفال وملفات المراجعة الخاصة بالسنة المالية.',
            'عند فتح فترة محاسبية يعالج النظام الأقفال المرتبطة بها لضمان إمكانية الترحيل وإنشاء القيود الجديدة.',
        ],
        'links' => [
            ['label' => 'إعدادات السنة المالية', 'href' => '/car_detailing_system/modules/settings/financial_periods.php'],
            ['label' => 'إدارة الفترات', 'href' => '/car_detailing_system/modules/reports/periods.php'],
            ['label' => 'الإقفال السنوي', 'href' => '/car_detailing_system/modules/platform/annual_closing/index.php'],
        ],
    ],
    [
        'title' => 'المستخدمون والصلاحيات والتدقيق',
        'icon' => 'fas fa-user-shield',
        'items' => [
            'المدير يمكنه إنشاء المستخدمين وتعطيلهم وربطهم بموظفين وتحديد صلاحياتهم لكل قسم أو وحدة.',
            'تعديل الحسابات والصلاحيات يسجل في سجلات تدقيق واضحة، كما يوجد تقرير تدقيق شامل داخل مركز التقارير.',
            'الصلاحيات يمكن تخصيصها فوق الدور العام لكل مستخدم عند الحاجة التشغيلية أو المحاسبية.',
        ],
        'links' => [
            ['label' => 'المستخدمون والصلاحيات', 'href' => '/car_detailing_system/modules/users/index.php'],
            ['label' => 'تقرير التدقيق', 'href' => '/car_detailing_system/modules/reports/audit.php'],
        ],
    ],
    [
        'title' => 'الإدارة العليا والمنصة',
        'icon' => 'fas fa-building-shield',
        'items' => [
            'يتوفر مسار سوبر أدمن لإدارة المؤسسات والمستخدمين والمنصة والإشعارات العامة ومراقبة التخزين والأمان.',
            'النظام يدعم تعدد المؤسسات مع إحصاءات مستقلة لكل مؤسسة وإمكانية الدخول كمشرف للمؤسسة عند الحاجة.',
            'يمكن تفعيل التكاملات والمنصة وميزات Power Automate والنسخ الاحتياطي على مستوى المؤسسات حسب الإعدادات.',
        ],
        'links' => [
            ['label' => 'لوحة السوبر أدمن', 'href' => '/car_detailing_system/super_admin/index.php'],
            ['label' => 'المؤسسات', 'href' => '/car_detailing_system/super_admin/tenants.php'],
            ['label' => 'الإشعارات العامة', 'href' => '/car_detailing_system/super_admin/notifications.php'],
        ],
    ],
    [
        'title' => 'الواجهة الحديثة وتجربة الاستخدام',
        'icon' => 'fas fa-wand-magic-sparkles',
        'items' => [
            'الواجهة الحالية تدعم الوضع الليلي وحفظ التفضيل تلقائيًا والتنقل الجانبي المصغر والبحث داخل القائمة.',
            'على الجوال يظهر شريط تنقل سفلي للوصول السريع إلى الرئيسية ونقطة البيع والعملاء والتقارير.',
            'تتوفر مكونات حديثة مثل الإشعارات المنبثقة ورسائل التأكيد والجداول القابلة للفرز وتأثيرات الواجهة المحسنة.',
        ],
        'links' => [
            ['label' => 'الرئيسية', 'href' => '/car_detailing_system/index.php'],
        ],
    ],
];

function guide_section_id(string $title): string
{
    $map = [
        'نظرة عامة' => 'overview',
        'المبيعات والعملاء' => 'sales-customers',
        'المشتريات والمخزون' => 'purchases-inventory',
        'المصروفات والتحويلات' => 'expenses-transfers',
        'الموظفون والرواتب' => 'employees-payroll',
        'التقارير والتحليل' => 'reports-analytics',
        'المحاسبة والفترات المالية' => 'accounting-periods',
        'المستخدمون والصلاحيات والتدقيق' => 'users-audit',
        'الإدارة العليا والمنصة' => 'super-admin-platform',
        'الواجهة الحديثة وتجربة الاستخدام' => 'modern-ui',
    ];

    return $map[$title] ?? 'section-' . substr(md5($title), 0, 8);
}

$workflows = [
    [
        'title' => 'دورة البيع اليومية',
        'steps' => [
            'إضافة أو اختيار العميل والسيارة.',
            'تحديد الخدمة أو المنتجات داخل الفاتورة.',
            'اختيار طريقة الدفع: كاش أو شبكة أو آجل.',
            'حفظ الفاتورة ثم طباعتها من PDF المعتمد أو متابعة المتبقي لاحقًا.',
        ],
    ],
    [
        'title' => 'دورة شراء مواد',
        'steps' => [
            'اختيار المورد وإدخال الأصناف والكميات والتكلفة.',
            'حفظ فاتورة الشراء لتحديث المخزون.',
            'عند الحاجة للاستهلاك التشغيلي يتم صرف المواد بأمر صرف مخزني.',
            'متابعة رصيد المورد من كشف الحساب أو تقرير الذمم.',
        ],
    ],
    [
        'title' => 'دورة رواتب الموظفين',
        'steps' => [
            'تسجيل السلف أو الغرامات خلال الشهر عند حدوثها.',
            'فتح شاشة صرف الرواتب للشهر المطلوب.',
            'مراجعة الأساسي والعمولات والخصومات وصافي المستحق.',
            'اعتماد الصرف وتثبيت المصروف المحاسبي تلقائيًا.',
        ],
    ],
    [
        'title' => 'دورة الفترات والإقفال',
        'steps' => [
            'تحديد نوع الفترات وبداية السنة المالية من الإعدادات.',
            'إنشاء أو مزامنة الفترات المحاسبية للسنة الحالية والقادمة.',
            'إغلاق الفترات عند نهاية العمل أو إعادة فتحها عند الحاجة المصرح بها.',
            'تنفيذ الإقفال السنوي وترحيل الأرصدة الافتتاحية للسنة التالية.',
        ],
    ],
];

if ($isPrintMode) {
    $printOptions = [
        'compact' => true,
        'show_toolbar' => false,
        'page_margin' => '5mm',
        'pdf_filename' => 'system-guide.pdf',
    ];
    render_report_print_header($page_title, 'دليل مرجعي لوحدات النظام والعمليات الرئيسية', $printOptions);
} else {
    include '../../includes/header.php';
}
?>
<?php if (!$isPrintMode): ?>
<style>
    .system-guide {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .system-guide .guide-intro {
        margin-bottom: 0;
    }

    .system-guide .guide-actions {
        align-items: stretch;
    }

    .system-guide .guide-actions .dashboard-hero__btn {
        text-decoration: none;
    }

    .system-guide .guide-highlight-card {
        position: relative;
        overflow: hidden;
        border-radius: var(--radius);
        background: linear-gradient(180deg, var(--surface) 0%, var(--surface-alt) 100%);
        border: 1px solid var(--line-soft);
        box-shadow: var(--shadow-sm);
    }

    .system-guide .guide-highlight-card::after {
        content: "";
        position: absolute;
        inset-inline-end: -26px;
        top: -26px;
        width: 96px;
        height: 96px;
        border-radius: 50%;
        background: rgba(90, 109, 181, 0.08);
    }

    .system-guide .guide-highlight-card .fw-bold {
        position: relative;
        z-index: 1;
        font-size: 1rem;
        line-height: 1.8;
    }

    .system-guide .guide-section-nav {
        display: flex;
        flex-wrap: wrap;
        gap: 0.65rem;
    }

    .system-guide .guide-section-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.65rem 0.95rem;
        border-radius: 999px;
        text-decoration: none;
        color: var(--text);
        background: var(--surface);
        border: 1px solid var(--line-soft);
        box-shadow: var(--shadow-xs);
        transition: all var(--duration-fast) var(--ease-out);
        font-size: 0.88rem;
        font-weight: 700;
    }

    .system-guide .guide-section-pill:hover {
        color: var(--primary);
        border-color: rgba(90, 109, 181, 0.25);
        transform: translateY(-2px);
    }

    .system-guide .guide-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1.25rem;
    }

    .system-guide .guide-section-card {
        border-radius: var(--radius);
        border: 1px solid var(--line-soft);
        background: linear-gradient(180deg, var(--surface) 0%, var(--surface-alt) 100%);
        box-shadow: var(--shadow-sm);
    }

    .system-guide .guide-section-card .card-body {
        padding: 1.4rem;
    }

    .system-guide .guide-section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
    }

    .system-guide .guide-section-title {
        display: flex;
        align-items: center;
        gap: 0.85rem;
    }

    .system-guide .guide-section-title .guide-icon {
        width: 54px;
        height: 54px;
        border-radius: 18px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, rgba(90, 109, 181, 0.12), rgba(124, 143, 213, 0.22));
        color: var(--primary);
    }

    .system-guide .guide-section-list {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        margin: 0 0 1rem;
        padding: 0;
        list-style: none;
    }

    .system-guide .guide-section-list li {
        display: flex;
        align-items: flex-start;
        gap: 0.7rem;
        line-height: 1.85;
    }

    .system-guide .guide-section-list li::before {
        content: "";
        width: 9px;
        height: 9px;
        margin-top: 0.6rem;
        border-radius: 50%;
        background: var(--primary);
        flex-shrink: 0;
        box-shadow: 0 0 0 4px rgba(90, 109, 181, 0.12);
    }

    .system-guide .guide-workflow-card {
        border: 1px solid var(--line-soft);
        border-radius: var(--radius);
        background: var(--surface);
        box-shadow: var(--shadow-sm);
    }

    .system-guide .guide-workflow-card ol {
        margin: 0;
        padding-inline-start: 1.2rem;
    }

    .system-guide .guide-workflow-card li {
        margin-bottom: 0.7rem;
        line-height: 1.8;
    }

    .system-guide .guide-note-list {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.9rem 1.25rem;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .system-guide .guide-note-list li {
        display: flex;
        align-items: flex-start;
        gap: 0.7rem;
        line-height: 1.8;
    }

    .system-guide .guide-note-list li i {
        margin-top: 0.25rem;
        color: var(--warning);
        flex-shrink: 0;
    }

    @media (max-width: 991.98px) {
        .system-guide .guide-grid,
        .system-guide .guide-note-list {
            grid-template-columns: 1fr;
        }
    }
</style>
<?php endif; ?>
<div class="container-fluid">
    <div class="system-guide">
    <?php if (!$isPrintMode): ?>
    <div class="dashboard-hero guide-intro">
        <div>
            <div class="dashboard-chip">
                <i class="fas fa-book-open"></i>
                <span>مرجع تشغيلي محدث</span>
            </div>
            <h2>دليل النظام الحالي</h2>
            <p>صفحة مرجعية تعرض الوحدات العاملة فعليًا داخل النظام، أهم مزايا التشغيل والمحاسبة، وأسرع المسارات للوصول إلى الشاشات التي يعتمد عليها الفريق يوميًا.</p>
            <div class="dashboard-hero__metrics">
                <div class="hero-metric">
                    <span>الأقسام المغطاة</span>
                    <strong><?php echo count($sections); ?></strong>
                </div>
                <div class="hero-metric">
                    <span>الدورات التشغيلية</span>
                    <strong><?php echo count($workflows); ?></strong>
                </div>
                <div class="hero-metric">
                    <span>مراجع سريعة</span>
                    <strong><?php echo count($quickLinks); ?></strong>
                </div>
            </div>
        </div>
        <div class="dashboard-hero__actions guide-actions">
            <a href="/car_detailing_system/index.php" class="dashboard-hero__btn btn btn-light">
                <i class="fas fa-house"></i>
                <span>العودة للرئيسية</span>
            </a>
            <a href="/car_detailing_system/modules/reports/index.php" class="dashboard-hero__btn btn btn-outline-light">
                <i class="fas fa-chart-column"></i>
                <span>فتح مركز التقارير</span>
            </a>
            <a href="<?php echo htmlspecialchars(report_print_url()); ?>" target="_blank" class="dashboard-hero__btn btn btn-success">
                <i class="fas fa-print"></i>
                <span>طباعة</span>
            </a>
        </div>
    </div>
    <?php else: ?>
    <div class="card mb-4">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h5 class="mb-1">دليل استخدام النظام</h5>
                <div class="text-muted">مرجع محدث يعرض الوحدات الحالية والميزات الإدارية والتشغيلية والمحاسبية في النظام.</div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <?php foreach ($highlights as $highlight): ?>
            <div class="col-md-4">
                <div class="card h-100 guide-highlight-card border-0">
                    <div class="card-body">
                        <div class="text-muted small mb-2"><?php echo htmlspecialchars($highlight['label']); ?></div>
                        <div class="fw-bold"><?php echo htmlspecialchars($highlight['value']); ?></div>
                        <?php if (!$isPrintMode): ?>
                            <div class="sparkline sparkline--up mt-3" aria-hidden="true">
                                <span class="sparkline__bar"></span>
                                <span class="sparkline__bar"></span>
                                <span class="sparkline__bar"></span>
                                <span class="sparkline__bar"></span>
                                <span class="sparkline__bar"></span>
                                <span class="sparkline__bar"></span>
                                <span class="sparkline__bar"></span>
                                <span class="sparkline__bar"></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (!$isPrintMode): ?>
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                <div>
                    <h5 class="mb-1">روابط سريعة</h5>
                    <div class="text-muted">اختصارات إلى أكثر الشاشات استخدامًا في التشغيل اليومي.</div>
                </div>
                <span class="badge-modern badge-modern--primary">
                    <i class="fas fa-bolt"></i>
                    <span>وصول مباشر</span>
                </span>
            </div>
            <div class="quick-links">
                <?php foreach ($quickLinks as $link): ?>
                    <a class="quick-link" href="<?php echo htmlspecialchars($link['href']); ?>">
                        <span class="quick-link__icon quick-link__icon--<?php echo htmlspecialchars($link['tone']); ?>">
                            <i class="<?php echo htmlspecialchars($link['icon']); ?>"></i>
                        </span>
                        <span class="quick-link__text">
                            <strong><?php echo htmlspecialchars($link['label']); ?></strong>
                            <span><?php echo htmlspecialchars($link['desc']); ?></span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                <div>
                    <h5 class="mb-1">خريطة الدليل</h5>
                    <div class="text-muted">تنقل سريع بين أقسام النظام الرئيسية.</div>
                </div>
                <span class="badge-modern badge-modern--info">
                    <i class="fas fa-map-signs"></i>
                    <span>تنقل داخلي</span>
                </span>
            </div>
            <div class="guide-section-nav">
                <?php foreach ($sections as $section): ?>
                    <a class="guide-section-pill" href="#<?php echo htmlspecialchars(guide_section_id($section['title'])); ?>">
                        <i class="<?php echo htmlspecialchars($section['icon']); ?>"></i>
                        <span><?php echo htmlspecialchars($section['title']); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="guide-grid mb-4">
        <?php foreach ($sections as $section): ?>
            <div id="<?php echo htmlspecialchars(guide_section_id($section['title'])); ?>">
                <div class="card h-100 guide-section-card">
                    <div class="card-body">
                        <div class="guide-section-head">
                            <div class="guide-section-title">
                                <div class="guide-icon">
                                    <i class="<?php echo htmlspecialchars($section['icon']); ?> fs-4"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1"><?php echo htmlspecialchars($section['title']); ?></h5>
                                    <div class="text-muted small">ملخص سريع لأهم ما يغطيه هذا القسم داخل النظام.</div>
                                </div>
                            </div>
                            <span class="badge-modern badge-modern--primary">
                                <i class="fas fa-layer-group"></i>
                                <span><?php echo count($section['items']); ?> نقاط</span>
                            </span>
                        </div>

                        <ul class="guide-section-list">
                            <?php foreach ($section['items'] as $item): ?>
                                <li><?php echo htmlspecialchars($item); ?></li>
                            <?php endforeach; ?>
                        </ul>

                        <?php if (!empty($section['links'])): ?>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($section['links'] as $link): ?>
                                    <a class="btn btn-sm btn-outline-primary" href="<?php echo htmlspecialchars($link['href']); ?>">
                                        <?php echo htmlspecialchars($link['label']); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>أهم الدورات التشغيلية</span>
            <span class="badge-modern badge-modern--success">
                <i class="fas fa-gears"></i>
                <span>خطوات عملية</span>
            </span>
        </div>
        <div class="card-body">
            <div class="row g-4">
                <?php foreach ($workflows as $workflow): ?>
                    <div class="col-lg-4">
                        <div class="guide-workflow-card p-3 h-100">
                            <h6 class="fw-bold mb-3"><?php echo htmlspecialchars($workflow['title']); ?></h6>
                            <ol class="mb-0">
                                <?php foreach ($workflow['steps'] as $step): ?>
                                    <li class="mb-2"><?php echo htmlspecialchars($step); ?></li>
                                <?php endforeach; ?>
                            </ol>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>ملاحظات مهمة</span>
            <span class="badge-modern badge-modern--warning">
                <i class="fas fa-triangle-exclamation"></i>
                <span>قبل التنفيذ</span>
            </span>
        </div>
        <div class="card-body">
            <ul class="guide-note-list">
                <li><i class="fas fa-circle-exclamation"></i><span>لا يفضّل حذف الحركات المالية بعد تسجيلها، والأفضل استخدام الإلغاء أو العكس المحاسبي عندما يكون متاحًا.</span></li>
                <li><i class="fas fa-calendar-day"></i><span>التقارير والقيود تعتمد على صحة التاريخ والفترة المحاسبية، لذلك راجع السنة المالية والفترة المفتوحة قبل حفظ العمليات المهمة.</span></li>
                <li><i class="fas fa-user-check"></i><span>إذا أردت منع حفظ الفواتير بدون موظف منفذ، فعّل خيار "إلزام تحديد الموظف" من إعدادات المؤسسة.</span></li>
                <li><i class="fas fa-clipboard-check"></i><span>عند وجود مشكلة في القيود أو الترحيل أو منع الحفظ، راجع شاشة الفترات المحاسبية وسجل التدقيق قبل أي تعديل يدوي.</span></li>
                <li><i class="fas fa-database"></i><span>النسخ الاحتياطي والصلاحيات والإشعارات العامة من أهم أدوات الإدارة ويجب مراجعتها دوريًا في البيئات متعددة المؤسسات.</span></li>
                <li><i class="fas fa-print"></i><span>وضع العرض والطباعة مصمم لتقديم مخرجات أوضح، لذلك يفضل استخدام زر الطباعة المعتمد بدل الطرق اليدوية القديمة.</span></li>
            </ul>
        </div>
    </div>
    </div>
</div>
<?php
if ($isPrintMode) {
    render_report_print_footer(true, $printOptions ?? []);
} else {
    include '../../includes/footer.php';
}
?>

