<?php
require_once 'config/database.php';

try {
    echo "هذا السكربت مخصص لترحيل ترميزات MySQL القديمة فقط، ولا يحتاج تشغيلًا على PostgreSQL.\n";
    echo "إذا كنت قد بدأت الترحيل إلى PostgreSQL، فاتركه متوقفًا.\n";
} catch (Exception $e) {
    echo "خطأ عام: " . $e->getMessage() . "\n";
}
