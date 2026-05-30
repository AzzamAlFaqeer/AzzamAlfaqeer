<?php
require_once __DIR__ . '/../config/database.php';

$stmt = $pdo->query('SELECT id, title, message FROM platform_notifications ORDER BY id');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Current state:\n";
foreach ($rows as $r) {
    echo "ID {$r['id']}: " . substr($r['message'], 0, 100) . "\n";
}

// Now fix with hardcoded values + error preservation
$fixes = [
    1 => ['tenant' => 9,  'year' => 2026, 'ref' => null],
    2 => ['tenant' => 10, 'year' => 2026, 'ref' => null],
    3 => ['tenant' => 11, 'year' => 2026, 'ref' => null],
    4 => ['tenant' => 12, 'year' => 2026, 'ref' => null],
    5 => ['tenant' => 13, 'year' => 2026, 'ref' => null],
    6 => ['tenant' => 14, 'year' => 2026, 'ref' => null],
    7 => ['tenant' => 15, 'year' => 2026, 'ref' => null],
    8 => ['tenant' => 16, 'year' => 2026, 'ref' => 'AC-76965C7592'],
    9 => ['tenant' => 17, 'year' => 2026, 'ref' => 'AC-FD864D30EC'],
    10=> ['tenant' => 18, 'year' => 2026, 'ref' => 'AC-32A40376EA'],
];

$upd = $pdo->prepare("UPDATE platform_notifications SET title = ?, message = ? WHERE id = ?");

foreach ($rows as $r) {
    $id = $r['id'];
    $msg = $r['message'];
    $f = $fixes[$id];
    
    if ($f['ref']) {
        // Success
        $newTitle = 'إتمام الإقفال السنوي';
        $newMsg   = "تم إقفال السنة {$f['year']} للمؤسسة {$f['tenant']} بنجاح. المرجع {$f['ref']}";
    } else {
        // Failure - preserve any error message after "السبب:"
        $error = '';
        if (preg_match('/السبب:\s*(.+)$/s', $msg, $m)) {
            $error = trim($m[1]);
        }
        if (empty($error)) $error = 'خطأ غير معروف';
        $newTitle = 'فشل الإقفال السنوي';
        $newMsg   = "فشل تنفيذ إقفال السنة {$f['year']} للمؤسسة {$f['tenant']}. السبب: {$error}";
    }
    
    $upd->execute([$newTitle, $newMsg, $id]);
    echo "ID $id: $newTitle — " . substr($newMsg, 0, 100) . "\n";
}

echo "\nAll fixed.\n";
