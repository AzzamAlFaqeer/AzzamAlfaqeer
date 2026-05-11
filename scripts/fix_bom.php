<?php
$files = [
    'C:/xamppnew/htdocs/car_detailing_system/includes/business_logic.php',
    'C:/xamppnew/htdocs/car_detailing_system/modules/invoices/reverse_payment.php',
    'C:/xamppnew/htdocs/car_detailing_system/modules/invoices/void.php',
];
foreach ($files as $file) {
    $c = file_get_contents($file);
    if (substr($c, 0, 3) === "\xEF\xBB\xBF") {
        $c = substr($c, 3);
        file_put_contents($file, $c);
        echo "Fixed BOM: $file\n";
    }
}