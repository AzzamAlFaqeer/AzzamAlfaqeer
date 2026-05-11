<?php
function reverse_encoding($path) {
    echo "Processing $path...\n";
    $content = file_get_contents($path);
    if ($content === false) return;

    // Try one layer of reversal
    $test = @mb_convert_encoding($content, 'ISO-8859-1', 'UTF-8');
    if ($test && $test !== $content && mb_check_encoding($test, 'UTF-8')) {
        echo "Successfully reversed one layer for $path\n";
        file_put_contents($path, $test);
        return true;
    }
    
    // Try another way (if the bytes were actually CP1252/ISO-8859-1 to start with)
    $test = @mb_convert_encoding($content, 'UTF-8', 'ISO-8859-1');
    if ($test && $test !== $content && mb_check_encoding($test, 'UTF-8')) {
        // Only save if it looks like Arabic
        if (strpos($test, 'خطة') !== false || strpos($test, 'النظام') !== false || strpos($test, 'العملاء') !== false) {
             echo "Successfully converted from ISO-8859-1 to UTF-8 for $path\n";
             file_put_contents($path, $test);
             return true;
        }
    }

    echo "Could not fix $path\n";
    return false;
}

reverse_encoding('includes/business_logic.php');
reverse_encoding('modules/invoices/void.php');
reverse_encoding('modules/invoices/reverse_payment.php');
reverse_encoding('modules/suppliers/reverse_payment.php');
reverse_encoding('docs/implementation_plan.md');
