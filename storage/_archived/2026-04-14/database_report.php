<?php
require_once 'config/database.php';

try {
    $stmt = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = current_schema() ORDER BY table_name");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

    echo "تقرير محتوى قاعدة البيانات - Car Detailing System\n";
    echo "================================================\n\n";

    echo "قائمة الجداول وعدد السجلات:\n";
    echo "------------------------------\n";

    foreach ($tables as $table) {
        $quotedTable = '"' . str_replace('"', '""', $table) . '"';
        $countStmt = $pdo->query("SELECT COUNT(*) as count FROM {$quotedTable}");
        $count = $countStmt->fetch(PDO::FETCH_ASSOC)['count'];
        echo "$table: $count سجل\n";
    }

    echo "\n\nتفاصيل الجداول الرئيسية:\n";
    echo "------------------------\n";

    if (in_array('customers', $tables, true)) {
        $stmt = $pdo->query("SELECT COUNT(*) as total, COALESCE(SUM(total_credit), 0) as total_credit FROM customers WHERE is_active = 1");
        $customers = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "العملاء النشطين: {$customers['total']} (إجمالي الائتمان: {$customers['total_credit']} ريال)\n";
    }

    if (in_array('invoices', $tables, true)) {
        $stmt = $pdo->query("SELECT COUNT(*) as total, COALESCE(SUM(total_amount), 0) as total_amount FROM invoices WHERE is_void = 0");
        $invoices = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "الفواتير: {$invoices['total']} (إجمالي المبلغ: {$invoices['total_amount']} ريال)\n";
    }

    if (in_array('employees', $tables, true)) {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM employees WHERE is_active = 1");
        $employees = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "الموظفين النشطين: {$employees['total']}\n";
    }

    if (in_array('services', $tables, true)) {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM services WHERE is_active = 1");
        $services = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "الخدمات النشطة: {$services['total']}\n";
    }

    if (in_array('products', $tables, true)) {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE is_active = 1");
        $products = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "المنتجات النشطة: {$products['total']}\n";
    }
} catch (PDOException $e) {
    echo "خطأ في الاتصال: " . $e->getMessage();
}