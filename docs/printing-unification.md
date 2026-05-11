# توحيد الطباعة وإخراج PDF

## الوضع الحالي

- المحرك الموحد المعتمد هو `Dompdf`.
- يوجد الآن قماش طباعة مشترك في [`includes/report_print.php`](../includes/report_print.php).
- القماش يدعم:
  - رأس موحد للمؤسسة
  - وضع HTML للطباعة
  - وضع PDF مباشر عبر `?pdf=1`
  - هوامش وأحجام صفحات قابلة للضبط
  - قوالب عامة جاهزة للعناصر المتكررة

## الهدف

- توحيد شكل وطريقة إخراج:
  - الفواتير
  - كشوف الحساب
  - التقارير المالية والإدارية
  - السندات والمستندات القابلة للطباعة
- جعل كل مستند يمر عبر نفس:
  - Data Source
  - Template
  - PDF Engine
  - Styling System

## الهيكلية المقترحة

1. **مصدر البيانات**
   - كل صفحة تجمع بياناتها في مصفوفة موحدة.
   - لا يُطبع أي HTML مباشر قبل بناء المصفوفة.

2. **قالب العرض**
   - الاعتماد على قالب CSS/HTML واحد داخل `includes/report_print.php`.
   - الصفحات تُمرّر فقط المحتوى.

3. **العناصر العامة**
   - Hero section
   - Stats cards
   - Meta cards
   - Tables
   - Notes
   - Signatures

4. **الإخراج**
   - `?print=1` لعرض HTML قابل للطباعة
   - `?pdf=1` لتحويل نفس الـHTML إلى PDF

## دوال القالب الموحد

- `render_report_print_header($title, $subtitle, $options)`
- `render_report_print_footer($autoPrint, $options)`
- `render_report_hero(...)`
- `render_report_stat(...)`
- `render_report_meta_card(...)`
- `render_report_section(...)`
- `render_report_table(...)`
- `render_report_note(...)`
- `render_report_signatures(...)`

## مثال فاتورة

```php
require_once '../../includes/report_print.php';

render_report_print_header('فاتورة خدمة', 'رقم الفاتورة: ' . $invoice['invoice_number'], [
    'page_margin' => '8mm',
    'pdf_filename' => 'invoice-' . $invoice['invoice_number'] . '.pdf',
]);

render_report_hero(
    'فاتورة تشغيلية',
    'فاتورة خدمة',
    'نسخة مهيأة للطباعة والاستعراض الرقمي مع بيانات العميل والسيارة والبنود.',
    [
        ['label' => 'رقم الفاتورة', 'value' => report_print_escape($invoice['invoice_number'])],
        ['label' => 'الحالة', 'value' => report_print_escape($invoice['status_label'])],
    ]
);

render_report_section(
    'بيانات الفاتورة',
    'ملخص التعريف الأساسي',
    ob_get_clean()
);

render_report_signatures([
    ['label' => 'توقيع العميل'],
    ['label' => 'اعتماد المحاسب'],
]);

render_report_print_footer();
```

## مثال كشف حساب

```php
render_report_print_header('كشف حساب عميل', $subtitle, [
    'show_contact' => true,
    'compact' => true,
]);

render_report_hero(
    'كشف حساب',
    'حركة العميل',
    'ملخص يوضح إجمالي الخدمات والمدفوعات والمتبقي خلال الفترة المحددة.',
    [
        ['label' => 'العميل', 'value' => report_print_escape($customer['name'])],
        ['label' => 'الهاتف', 'value' => report_print_escape($customer['phone'])],
    ]
);

render_report_table(
    ['رقم الفاتورة', 'التاريخ', 'الإجمالي', 'المدفوع', 'المتبقي'],
    $rows,
    function ($row) {
        echo '<tr>';
        echo '<td>' . report_print_escape($row['invoice_number']) . '</td>';
        echo '<td>' . report_print_escape($row['invoice_date']) . '</td>';
        echo '<td>' . number_format((float) $row['total_amount'], 2) . '</td>';
        echo '<td>' . number_format((float) $row['paid_amount'], 2) . '</td>';
        echo '<td>' . number_format((float) $row['remaining_credit'], 2) . '</td>';
        echo '</tr>';
    }
);

render_report_print_footer(true, ['compact' => true]);
```

## مثال تقرير مالي

```php
render_report_print_header($page_title, $printSubtitle, [
    'page_margin' => '10mm',
    'show_toolbar' => false,
]);

render_report_hero(
    'تقرير إداري',
    $page_title,
    $printSubtitle,
    [
        ['label' => 'من تاريخ', 'value' => report_print_escape($fromDate)],
        ['label' => 'إلى تاريخ', 'value' => report_print_escape($toDate)],
    ]
);

render_report_section(
    'النتائج',
    'ملخص الأرقام الرئيسية',
    '
        <div class="report-doc__stats">
            ...
        </div>
    '
);

render_report_print_footer();
```

## أفضل الممارسات

- اجعل كل صفحة تجمع البيانات أولًا ثم تطبع.
- لا تكرر CSS محليًا إلا عند الحاجة القصوى.
- استخدم نفس layout للأرقام، التواريخ، والحالات عبر النظام.
- لا تنشئ HTML مختلفًا لكل مستند إذا كان بإمكانك تغيير المحتوى فقط.
- استخدم `compact` للمستندات الطويلة التي تحتاج كثافة أعلى.
- إذا احتجت PDF، استخدم نفس الصفحة مع `?pdf=1` بدل إنشاء مسار منفصل.
- لا تعيد بناء القالب داخل كل صفحة.
- فعّل `show_contact` فقط للمستندات التي تحتاج بيانات المؤسسة الإضافية.

## ملاحظات أداء

- Dompdf مناسب للتقارير التشغيلية والمالية المتوسطة.
- للمستندات الضخمة جدًا:
  - قسّم الصفحات إلى دفعات
  - أو صدّر PDF على مستوى الفترات الزمنية
  - أو خزّن النسخة الناتجة مؤقتًا إذا كانت البيانات ثابتة
- استخدم نفس القالب مع تغيير المصفوفة بدلًا من إنشاء HTML جديد لكل حالة.

## النتيجة

- نفس محرك PDF
- نفس القالب
- نفس أسلوب الهرميات البصرية
- صيانة أسهل
- قابلية توسع أعلى
- إخراج أقرب لأنظمة ERP الحديثة
