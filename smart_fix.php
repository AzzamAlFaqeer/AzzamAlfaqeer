<?php
function reverse_mojibake($text) {
    // This is the common double-UTF8 reversal
    $test = @mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8');
    if ($test && mb_check_encoding($test, 'UTF-8')) {
        return $test;
    }
    return $text;
}

function fix_file_content($path) {
    echo "Fixing $path...\n";
    $content = file_get_contents($path);
    if ($content === false) return;

    // Use a regex to find suspicious strings in quotes
    $fixed = preg_replace_callback('/\'([^\']+)\'|"([^"]+)"/', function($matches) {
        $str = $matches[1] ?: $matches[2];
        // If the string contains suspicious mojibake markers
        if (preg_match('/[ط¸ظ†ط§ط¹ط³طھط±ط®ظ…ظ„ظٹظ‡ظˆ]/', $str)) {
             $rev = reverse_mojibake($str);
             if ($rev !== $str) {
                 return ($matches[1] ? "'" : '"') . $rev . ($matches[1] ? "'" : '"');
             }
        }
        return $matches[0];
    }, $content);

    if ($fixed !== $content) {
        echo "Found and fixed mojibake in $path. Saving...\n";
        file_put_contents($path, $fixed);
    } else {
        echo "No changes needed for $path (via regex).\n";
        
        // Try full file reversal if it's mostly mojibake
        $full_rev = reverse_mojibake($content);
        if ($full_rev !== $content && mb_check_encoding($full_rev, 'UTF-8') && strpos($full_rev, '<?php') !== false) {
             echo "Found and fixed mojibake in $path (full file). Saving...\n";
             file_put_contents($path, $full_rev);
        }
    }
}

$files = [
    'includes/business_logic.php',
    'modules/invoices/void.php',
    'modules/invoices/reverse_payment.php',
    'modules/suppliers/reverse_payment.php',
    'docs/encoding_repair_plan.md'
];

foreach ($files as $file) {
    fix_file_content($file);
}
