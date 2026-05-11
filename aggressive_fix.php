<?php
function fix_file($path) {
    echo "Fixing $path...\n";
    $content = file_get_contents($path);
    if ($content === false) {
        echo "Could not read $path\n";
        return;
    }

    $current = $content;
    $fixed = false;
    
    // Try up to 4 layers of reversal
    for ($i = 1; $i <= 4; $i++) {
        $test = @mb_convert_encoding($current, 'ISO-8859-1', 'UTF-8');
        if ($test && $test !== $current && mb_check_encoding($test, 'UTF-8')) {
            $current = $test;
            echo "Layer $i reversal successful.\n";
            $fixed = true;
        } else {
            break;
        }
    }

    if ($fixed) {
        if (strpos($current, 'خطة') !== false || strpos($current, 'النظام') !== false || strpos($current, 'العملاء') !== false || strpos($current, 'الصندوق') !== false) {
            echo "Success! Arabic words found. Saving...\n";
            file_put_contents($path, $current);
        } else {
            echo "Reversal seemed to work but no common Arabic words found. Not saving.\n";
            // Show a bit of the result
            echo "Preview: " . substr($current, 0, 100) . "\n";
        }
    } else {
        echo "No mojibake detected or could not be reversed.\n";
    }
}

fix_file('docs/implementation_plan.md');
fix_file('includes/business_logic.php');
fix_file('modules/invoices/void.php');
fix_file('modules/invoices/reverse_payment.php');
fix_file('modules/suppliers/reverse_payment.php');
