<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/tenant.php';
require_once '../../includes/report_print.php';

require_permission('invoices');

if (!isset($_GET['pdf'])) {
    $_GET['pdf'] = '1';
}

$tenantId = current_tenant_id();
$id = (int) ($_GET['id'] ?? 0);

$invoiceSql = "
    SELECT i.*, c.name AS customer_name, c.phone AS customer_phone, cc.plate_number, cc.car_name, cc.car_type, cc.car_model
    FROM invoices i
    LEFT JOIN customers c ON c.id = i.customer_id";
if (tenant_column_exists($pdo, 'customers', 'tenant_id')) {
    $invoiceSql .= " AND c.tenant_id = {$tenantId}";
}
$invoiceSql .= "
    LEFT JOIN customer_cars cc ON cc.id = i.customer_car_id";
if (tenant_column_exists($pdo, 'customer_cars', 'tenant_id')) {
    $invoiceSql .= " AND cc.tenant_id = {$tenantId}";
}
$invoiceSql .= "
    WHERE i.id = ?";
$invoiceParams = [$id];
if (tenant_column_exists($pdo, 'invoices', 'tenant_id')) {
    $invoiceSql .= " AND i.tenant_id = ?";
    $invoiceParams[] = $tenantId;
}
$stmt = $pdo->prepare($invoiceSql);
$stmt->execute($invoiceParams);
$invoice = $stmt->fetch();

if (!$invoice) {
    exit('الفاتورة غير موجودة.');
}

$itemsSql = "SELECT * FROM invoice_items WHERE invoice_id = ?";
$itemsParams = [$id];
if (tenant_column_exists($pdo, 'invoice_items', 'tenant_id')) {
    $itemsSql .= " AND tenant_id = ?";
    $itemsParams[] = $tenantId;
}
$itemsSql .= " ORDER BY id ASC";
$itemsStmt = $pdo->prepare($itemsSql);
$itemsStmt->execute($itemsParams);
$items = $itemsStmt->fetchAll();

$institution = institution_profile();
$logoUrl = institution_logo_url((string) ($institution['logo_path'] ?? ''));
$invoiceNumber = (string) ($invoice['invoice_number'] ?? '-');
$invoiceDate = !empty($invoice['invoice_date']) ? date('Y-m-d H:i', strtotime((string) $invoice['invoice_date'])) : '-';
$carTypeLabel = trim(($invoice['car_type'] ?? '') . ' ' . ($invoice['car_model'] ?? ''));
$cashPaid = (float) ($invoice['cash_paid'] ?? 0);
$networkPaid = (float) ($invoice['network_paid'] ?? 0);
$totalPaid = $cashPaid + $networkPaid;
$remaining = (float) ($invoice['remaining_credit'] ?? 0);
$paymentMethod = trim((string) ($invoice['payment_method'] ?? ''));
if ($paymentMethod === '') {
    if ($cashPaid > 0 && $networkPaid > 0) {
        $paymentMethod = 'مختلط';
    } elseif ($cashPaid > 0) {
        $paymentMethod = 'نقدًا';
    } elseif ($networkPaid > 0) {
        $paymentMethod = 'شبكة';
    } else {
        $paymentMethod = '-';
    }
}
$notes = report_print_clean_text((string) ($invoice['notes'] ?? ''));

render_report_print_header('فاتورة خدمة', 'رقم الفاتورة: ' . $invoiceNumber, [
    'compact' => true,
    'show_toolbar' => false,
    'show_brand_header' => false,
    'show_print_header' => false,
    'page_margin' => '5mm',
    'body_class' => 'invoice-print',
    'credit_text' => '',
    'pdf_filename' => 'invoice-' . preg_replace('/[^A-Za-z0-9_-]+/', '-', $invoiceNumber) . '.pdf',
]);
?>
<style>
    .invoice-doc {
        color: #1E1F35;
        font-size: 10.5pt;
        line-height: 1.25;
        font-family: 'Cairo', 'Tajawal', sans-serif;
    }

    .invoice-doc__head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 8px;
        margin-bottom: 8px;
        border-bottom: 1px solid #E5E7EB;
    }

    .invoice-doc__brand {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .invoice-doc__logo {
        width: 48px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 48px;
        background: linear-gradient(135deg, #5A6DB5, #7C8FD5);
        border-radius: 12px;
        color: #fff;
        font-size: 14pt;
    }

    .invoice-doc__logo img {
        max-width: 48px;
        max-height: 48px;
        object-fit: contain;
    }

    .invoice-doc__logo-fallback {
        width: 48px;
        height: 48px;
        border: 1px dashed #E5E7EB;
        border-radius: 10px;
    }

    .invoice-doc__brand-text {
        min-width: 0;
    }

    .invoice-doc__shop {
        font-size: 15pt;
        font-weight: 800;
        line-height: 1.1;
        margin-bottom: 2px;
    }

    .invoice-doc__shop-sub {
        font-size: 8.5pt;
        color: #6B7280;
        line-height: 1.35;
    }

    .invoice-doc__titlebox {
        text-align: left;
        direction: ltr;
        min-width: 140px;
        padding: 6px 10px;
        border: 1px solid #E5E7EB;
        border-radius: 12px;
        background: #F7F8FA;
    }

    .invoice-doc__badge {
        font-size: 8.5pt;
        font-weight: 800;
        color: #5A6DB5;
        margin-bottom: 2px;
        text-transform: uppercase;
        letter-spacing: .03em;
    }

    .invoice-doc__number {
        font-size: 15pt;
        font-weight: 800;
        line-height: 1.1;
    }

    .invoice-doc__date {
        font-size: 8.8pt;
        color: #6B7280;
        margin-top: 2px;
    }

    .invoice-doc__meta {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 6px 8px;
        margin-bottom: 8px;
    }

    .invoice-doc__meta-item {
        border: 1px solid #E5E7EB;
        border-radius: 10px;
        padding: 6px 8px;
        background: #fff;
    }

    .invoice-doc__meta-label {
        font-size: 8.3pt;
        color: #6B7280;
        margin-bottom: 2px;
    }

    .invoice-doc__meta-value {
        font-size: 10pt;
        font-weight: 700;
        color: #1E1F35;
        line-height: 1.25;
        word-break: break-word;
    }

    .invoice-doc__table-wrap {
        border: 1px solid #E5E7EB;
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 8px;
    }

    .invoice-doc__table {
        width: 100%;
        border-collapse: collapse;
        font-size: 9.8pt;
        line-height: 1.2;
    }

    .invoice-doc__table thead th {
        background: #1E1F35;
        color: #fff;
        padding: 6px 7px;
        text-align: right;
        font-weight: 700;
        white-space: nowrap;
    }

    .invoice-doc__table tbody td {
        padding: 5px 7px;
        border-top: 1px solid #F3F4F6;
        vertical-align: top;
    }

    .invoice-doc__table tbody tr:nth-child(even) td {
        background: #F7F8FA;
    }

    .invoice-doc__table tfoot th,
    .invoice-doc__table tfoot td {
        padding: 6px 7px;
        background: #F3F4F6;
        font-weight: 800;
        border-top: 1px solid #E5E7EB;
    }

    .invoice-doc__table .num {
        text-align: left;
        direction: ltr;
        white-space: nowrap;
    }

    .invoice-doc__summary {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 6px;
        margin-bottom: 8px;
    }

    .invoice-doc__summary-item {
        border: 1px solid #E5E7EB;
        border-radius: 10px;
        background: #F7F8FA;
        padding: 6px 8px;
    }

    .invoice-doc__summary-label {
        font-size: 8.3pt;
        color: #6B7280;
        margin-bottom: 2px;
    }

    .invoice-doc__summary-value {
        font-size: 11pt;
        font-weight: 800;
        color: #1E1F35;
        line-height: 1.15;
    }

    .invoice-doc__note {
        border: 1px dashed #E5E7EB;
        border-radius: 12px;
        padding: 8px 10px;
        margin-bottom: 8px;
        font-size: 9.5pt;
        line-height: 1.45;
        color: #4B5563;
        background: #FAFBFC;
    }

    .invoice-doc__footer {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 10px;
        margin-top: 4px;
        padding-top: 6px;
        border-top: 1px solid #E5E7EB;
        font-size: 9pt;
        color: #6B7280;
    }

    .invoice-doc__stamp {
        min-width: 150px;
        text-align: left;
        direction: ltr;
        font-weight: 700;
    }

    .invoice-doc .internal-note,
    .invoice-doc .debug-info,
    .invoice-doc .admin-only,
    .invoice-doc .system-note,
    .invoice-doc [data-print-role="internal"],
    .invoice-doc [data-print-hide="1"] {
        display: none !important;
    }

    @media print {
        .invoice-doc__table thead {
            display: table-header-group;
        }

        .invoice-doc__table tr,
        .invoice-doc__table thead,
        .invoice-doc__table tbody,
        .invoice-doc__table tfoot,
        .invoice-doc__meta-item,
        .invoice-doc__summary-item,
        .invoice-doc__table-wrap,
        .invoice-doc__note {
            break-inside: avoid;
            page-break-inside: avoid;
        }
    }
</style>

<div class="invoice-doc">
    <div class="invoice-doc__head">
        <div class="invoice-doc__brand">
            <div class="invoice-doc__logo">
                <?php if ($logoUrl !== ''): ?>
                    <img src="<?php echo report_print_escape($logoUrl); ?>" alt="Logo">
                <?php else: ?>
                    <div class="invoice-doc__logo">
                        <i class="fas fa-car-side"></i>
                    </div>
                <?php endif; ?>
            </div>
            <div class="invoice-doc__brand-text">
                <div class="invoice-doc__shop"><?php echo report_print_escape((string) ($institution['shop_name_ar'] ?? '')); ?></div>
                <div class="invoice-doc__shop-sub"><?php echo nl2br(report_print_escape((string) ($institution['address_ar'] ?? ''))); ?></div>
            </div>
        </div>
        <div class="invoice-doc__titlebox">
            <div class="invoice-doc__badge">فاتورة خدمة</div>
            <div class="invoice-doc__number"><?php echo report_print_escape($invoiceNumber); ?></div>
            <div class="invoice-doc__date">التاريخ: <?php echo report_print_escape($invoiceDate); ?></div>
        </div>
    </div>

    <div class="invoice-doc__meta">
        <div class="invoice-doc__meta-item">
            <div class="invoice-doc__meta-label">العميل</div>
            <div class="invoice-doc__meta-value"><?php echo report_print_escape((string) ($invoice['customer_name'] ?: '-')); ?></div>
        </div>
        <div class="invoice-doc__meta-item">
            <div class="invoice-doc__meta-label">اسم السيارة</div>
            <div class="invoice-doc__meta-value"><?php echo report_print_escape((string) ($invoice['car_name'] ?: '-')); ?></div>
        </div>
        <div class="invoice-doc__meta-item">
            <div class="invoice-doc__meta-label">لوحة السيارة</div>
            <div class="invoice-doc__meta-value"><?php echo report_print_escape((string) ($invoice['plate_number'] ?: '-')); ?></div>
        </div>
        <div class="invoice-doc__meta-item">
            <div class="invoice-doc__meta-label">نوع السيارة</div>
            <div class="invoice-doc__meta-value"><?php echo report_print_escape($carTypeLabel !== '' ? $carTypeLabel : '-'); ?></div>
        </div>
        <div class="invoice-doc__meta-item">
            <div class="invoice-doc__meta-label">طريقة الدفع</div>
            <div class="invoice-doc__meta-value"><?php echo report_print_escape($paymentMethod); ?></div>
        </div>
        <div class="invoice-doc__meta-item">
            <div class="invoice-doc__meta-label">رصيد الفاتورة</div>
            <div class="invoice-doc__meta-value"><?php echo $remaining > 0 ? 'يوجد رصيد متبقٍ' : 'مسددة بالكامل'; ?></div>
        </div>
    </div>

    <div class="invoice-doc__table-wrap">
        <table class="invoice-doc__table">
            <thead>
                <tr>
                    <th>الخدمة</th>
                    <th class="num" style="width: 12%;">الكمية</th>
                    <th class="num" style="width: 16%;">السعر</th>
                    <th class="num" style="width: 18%;">الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?php echo report_print_escape((string) ($item['item_name'] ?? '-')); ?></td>
                        <td class="num"><?php echo number_format((float) ($item['quantity'] ?? 0), 2); ?></td>
                        <td class="num"><?php echo format_amount((float) ($item['unit_price'] ?? 0)); ?></td>
                        <td class="num"><?php echo format_amount((float) ($item['total_price'] ?? 0)); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th>عدد البنود</th>
                    <td class="num"><?php echo count($items); ?></td>
                    <th>الإجمالي</th>
                    <td class="num"><?php echo format_amount((float) ($invoice['total_amount'] ?? 0)); ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="invoice-doc__summary">
        <?php if (isset($invoice['vat_amount']) && (float) $invoice['vat_amount'] > 0): ?>
        <div class="invoice-doc__summary-item">
            <div class="invoice-doc__summary-label">الإجمالي قبل الضريبة</div>
            <div class="invoice-doc__summary-value"><?php echo format_amount((float) $invoice['total_amount'] - (float) $invoice['vat_amount']); ?></div>
        </div>
        <div class="invoice-doc__summary-item">
            <div class="invoice-doc__summary-label">ضريبة القيمة المضافة (<?php echo number_format((float) ($invoice['vat_rate'] ?? 0), 2); ?>%)</div>
            <div class="invoice-doc__summary-value"><?php echo format_amount((float) $invoice['vat_amount']); ?></div>
        </div>
        <?php endif; ?>
        <div class="invoice-doc__summary-item">
            <div class="invoice-doc__summary-label">إجمالي الفاتورة</div>
            <div class="invoice-doc__summary-value"><?php echo format_amount((float) ($invoice['total_amount'] ?? 0)); ?></div>
        </div>
        <div class="invoice-doc__summary-item">
            <div class="invoice-doc__summary-label">المدفوع نقدًا</div>
            <div class="invoice-doc__summary-value"><?php echo format_amount($cashPaid); ?></div>
        </div>
        <div class="invoice-doc__summary-item">
            <div class="invoice-doc__summary-label">المدفوع شبكة</div>
            <div class="invoice-doc__summary-value"><?php echo format_amount($networkPaid); ?></div>
        </div>
        <div class="invoice-doc__summary-item">
            <div class="invoice-doc__summary-label">المتبقي</div>
            <div class="invoice-doc__summary-value"><?php echo format_amount($remaining); ?></div>
        </div>
    </div>

    <?php if ($notes !== ''): ?>
        <div class="invoice-doc__note">
            <strong>ملاحظات العميل:</strong><br>
            <?php echo nl2br(report_print_escape($notes)); ?>
        </div>
    <?php endif; ?>

    <div class="invoice-doc__footer">
        <div>شكراً لثقتكم</div>
        <div class="invoice-doc__stamp">ختم/توقيع</div>
    </div>
</div>
<?php render_report_print_footer(true, ['compact' => true, 'show_toolbar' => false]); ?>
