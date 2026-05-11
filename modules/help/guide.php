<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/report_print.php';

require_login();

$isPrintMode = is_report_print_mode();

$page_title = 'دليل النظام';

$sections = [
    [
        'title' => 'نظرة عامة',
        'icon' => 'fas fa-compass',
        'items' => [
            'النظام مخصص لإدارة محل التلميع والتفصيل والمحاسبة اليومية من شاشة واحدة.',
            'يمكن من خلاله تسجيل الفواتير، متابعة العملاء والموردين، إدارة المخزون، صرف الرواتب، وإصدار التقارير.',
            'كل حركة مالية أساسية يتم ربطها بقيود يومية وتقارير متابعة لسهولة المراجعة.',
        ],
    ],
    [
        'title' => 'الفواتير والعملاء',
        'icon' => 'fas fa-file-invoice',
        'items' => [
            'من صفحة الفواتير أو نقطة البيع يمكنك تسجيل فاتورة خدمة أو منتجات مع السيارة وطريقة الدفع.',
            'يمكن للمدير من إعدادات المؤسسة تفعيل إلزام اختيار الموظف المنفذ قبل حفظ الفاتورة.',
            'العملاء يمكن ربطهم بسيارات متعددة مع متابعة الزيارات والذمم لكل عميل.',
            'أي مبلغ غير مسدد بالكامل يظهر كذمة، ويمكن متابعة السداد لاحقًا من شاشة الفاتورة أو كشف الحساب.',
        ],
        'links' => [
            ['label' => 'نقطة البيع', 'href' => '/car_detailing_system/modules/invoices/pos.php'],
            ['label' => 'إعدادات المؤسسة', 'href' => '/car_detailing_system/modules/settings/institution.php'],
            ['label' => 'إدارة العملاء', 'href' => '/car_detailing_system/modules/customers/index.php'],
            ['label' => 'الفواتير', 'href' => '/car_detailing_system/modules/invoices/index.php'],
        ],
    ],
    [
        'title' => 'المشتريات والمخزون',
        'icon' => 'fas fa-boxes',
        'items' => [
            'المشتريات من الموردين تضيف الكميات إلى المخزون الرئيسي وتثبت تكلفة المواد.',
            'الصرف المخزني ينقل المواد من المخزون الرئيسي إلى الاستهلاك لتتبع المواد المستخدمة فعليًا.',
            'التنبيهات تظهر عندما يهبط رصيد المنتج إلى الحد الأدنى أو أقل.',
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
            'يمكن تسجيل المصروفات التشغيلية مثل الإيجار والكهرباء والرواتب وغيرها من التصنيفات.',
            'توريد الكاش لحساب الشبكة يسجل كتحويل داخلي بين الصندوق والشبكة وليس كمصروف.',
            'عمليات الإلغاء أو العكس المحاسبي تحفظ السجل الأصلي وتضيف قيدًا عكسيًا بدل الحذف المباشر.',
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
            'إدارة الموظفين تشمل بيانات الموظف ورقم الهوية ونوع الراتب والعمولات.',
            'يمكن تسجيل سلف وغرامات وخصومات غياب أو تأخير، ثم خصمها تلقائيًا عند صرف الراتب.',
            'شاشة صرف الرواتب تحتسب الأساسي والعمولات والسلف والغرامات مع إمكانية تعديل المستحق والمدفوع فعليًا.',
        ],
        'links' => [
            ['label' => 'إدارة الموظفين', 'href' => '/car_detailing_system/modules/employees/index.php'],
            ['label' => 'السلف والغرامات', 'href' => '/car_detailing_system/modules/employees/adjustments.php'],
            ['label' => 'صرف الرواتب', 'href' => '/car_detailing_system/modules/employees/payroll.php'],
        ],
    ],
    [
        'title' => 'التقارير',
        'icon' => 'fas fa-chart-column',
        'items' => [
            'مركز التقارير يجمع الإيرادات والأرباح والخسائر والذمم وكشوف الحساب والرواتب وقيود اليومية.',
            'لكل تقرير صفحة طباعة مستقلة تعرض نفس الفلاتر بنسخة مناسبة للطباعة.',
            'قيود اليومية توضح القيد الأصلي والقيد العكسي مع تفاصيل الحسابات المدينة والدائنة.',
        ],
        'links' => [
            ['label' => 'مركز التقارير', 'href' => '/car_detailing_system/modules/reports/index.php'],
            ['label' => 'قيود اليومية', 'href' => '/car_detailing_system/modules/reports/journal.php'],
            ['label' => 'كشوف الحساب', 'href' => '/car_detailing_system/modules/customers/statements.php'],
        ],
    ],
    [
        'title' => 'المستخدمون والصلاحيات',
        'icon' => 'fas fa-user-shield',
        'items' => [
            'المدير يمكنه إنشاء المستخدمين وتعطيلهم وربطهم بموظفين وتحديد صلاحياتهم لكل قسم.',
            'إعادة تعيين كلمة المرور وتعديل الصلاحيات تسجل في سجلات تدقيق واضحة داخل شاشة المستخدمين.',
            'الصلاحيات يمكن تخصيصها فوق الدور العام لكل مستخدم عند الحاجة.',
        ],
        'links' => [
            ['label' => 'المستخدمون والصلاحيات', 'href' => '/car_detailing_system/modules/users/index.php'],
        ],
    ],
];

$workflows = [
    [
        'title' => 'دورة البيع اليومية',
        'steps' => [
            'إضافة أو اختيار العميل والسيارة.',
            'تحديد الخدمة أو المنتجات داخل الفاتورة.',
            'اختيار طريقة الدفع: كاش أو شبكة أو آجل.',
            'حفظ الفاتورة ثم طباعتها أو متابعة المتبقي لاحقًا.',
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
<div class="container-fluid">
    <div class="card mb-4">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h5 class="mb-1">دليل استخدام النظام</h5>
                <div class="text-muted">شرح منظم لأقسام النظام والعمليات الأساسية مع إمكانية الطباعة كمرجع داخلي.</div>
            </div>
            <?php if (!$isPrintMode): ?>
            <a href="<?php echo htmlspecialchars(report_print_url()); ?>" target="_blank" class="btn btn-outline-success">
                <i class="fas fa-print"></i>
                <span>طباعة الدليل</span>
            </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <?php foreach ($sections as $section): ?>
            <div class="col-lg-6">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center" style="width:54px;height:54px;">
                                <i class="<?php echo htmlspecialchars($section['icon']); ?> fs-4 text-primary"></i>
                            </div>
                            <h5 class="mb-0"><?php echo htmlspecialchars($section['title']); ?></h5>
                        </div>

                        <ul class="mb-3">
                            <?php foreach ($section['items'] as $item): ?>
                                <li class="mb-2"><?php echo htmlspecialchars($item); ?></li>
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

    <div class="card mb-4">
        <div class="card-header">أهم الدورات التشغيلية</div>
        <div class="card-body">
            <div class="row g-4">
                <?php foreach ($workflows as $workflow): ?>
                    <div class="col-lg-4">
                        <div class="border rounded-3 p-3 h-100">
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

    <div class="card">
        <div class="card-header">ملاحظات مهمة</div>
        <div class="card-body">
            <ul class="mb-0">
                <li>لا يفضّل حذف الحركات المالية بعد تسجيلها، والأفضل استخدام الإلغاء أو العكس المحاسبي عندما يكون متاحًا.</li>
                <li>التقارير تعتمد على صحة إدخال البيانات اليومية، لذلك راجع التاريخ وطريقة الدفع والمبالغ قبل الحفظ.</li>
                <li>إذا أردت منع حفظ الفواتير بدون موظف منفذ، فعّل خيار "إلزام تحديد الموظف" من إعدادات المؤسسة.</li>
                <li>عند ملاحظة مشكلة في العربية أو الطباعة أو القيود، راجع مركز التقارير وقيود اليومية أولًا لأنهما أوضح مكان لتتبع الحركة.</li>
                <li>صفحة المستخدمين والصلاحيات مهمة جدًا للمدير من أجل ضبط الوصول لكل قسم ومراجعة سجل التدقيق.</li>
            </ul>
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

