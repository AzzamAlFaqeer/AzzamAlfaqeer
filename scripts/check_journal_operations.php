<?php
require_once __DIR__ . '/../config/database.php';

echo "=== العمليات المحاسبية في النظام ===\n\n";

$operations = [
    'invoice' => 'فاتورة بيع',
    'customer_payment' => 'سداد عميل',
    'supplier_payment' => 'سداد مورد',
    'purchase' => 'مشتريات',
    'expense' => 'مصروف',
    'employee_advance' => 'سلفة موظف',
    'employee_salary_payment' => 'صرف راتب',
    'cash_network_transfer' => 'تحويل كاش/شبكة',
    'general_receipt_voucher' => 'سند قبض',
    'general_payment_voucher' => 'سند صرف',
    'depreciation' => 'إهلاك أصول',
    'inventory_issue' => 'صرف مخزني',
    'manual' => 'قيد يدوي',
];

echo "العمليات المرتبطة بـ journal_entry:\n";
foreach ($operations as $type => $label) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM journal_entries WHERE reference_type = ?");
    $stmt->execute([$type]);
    $count = $stmt->fetchColumn();
    echo "  $label ($type): $count\n";
}

echo "\n=== ما ينقص ===\n";
echo "العمليات الناقصة التي يمكن إضافتها:\n";
echo "  - إهلاك الأصول (depreciation): قيد سنوي/شهري\n";
echo "  - إقفال الفترة (period close)\n";
echo "  - إقفال نهاية السنة (year close)\n";
echo "  - سندات قبض/صرف يدوية (manual voucher)\n";
echo "  - مطابقة بنكية (bank reconciliation)\n";