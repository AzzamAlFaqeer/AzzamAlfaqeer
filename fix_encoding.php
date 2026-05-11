<?php
$file = 'docs/implementation_plan.md';
$content = file_get_contents($file);

function fix_mojibake($text) {
    // Try to reverse double or triple UTF-8 encoding
    // This is a common pattern for mojibake
    $current = $text;
    for ($i = 0; $i < 3; $i++) {
        $test = @mb_convert_encoding($current, 'ISO-8859-1', 'UTF-8');
        if ($test && mb_check_encoding($test, 'UTF-8')) {
            $current = $test;
        } else {
            break;
        }
    }
    return $current;
}

$fixed = fix_mojibake($content);
echo "First 200 chars of fixed content:\n";
echo substr($fixed, 0, 500) . "\n";

if (strpos($fixed, 'خطة') !== false || strpos($fixed, 'النظام') !== false) {
    echo "\nSuccess! 'خطة' or 'النظام' found. Writing back to file...\n";
    file_put_contents($file, $fixed);
} else {
    echo "\nFailed to find common Arabic words. Trying another method...\n";
    // Try another common mojibake reversal
    $fixed = mb_convert_encoding($content, 'UTF-8', 'ISO-8859-1');
    $fixed = mb_convert_encoding($fixed, 'UTF-8', 'ISO-8859-1');
    echo "First 200 chars of second attempt:\n";
    echo substr($fixed, 0, 500) . "\n";
}
