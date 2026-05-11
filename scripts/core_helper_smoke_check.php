<?php
if (function_exists('sapi_windows_cp_set')) {
    @sapi_windows_cp_set(65001);
}

require_once __DIR__ . '/../includes/functions.php';

$checks = [];

function core_smoke_check(string $name, bool $ok, string $details): array
{
    return [
        'name' => $name,
        'ok' => $ok,
        'details' => $details,
    ];
}

$checks[] = core_smoke_check(
    'date_diff_ar سنة',
    date_diff_ar('2024-01-01', '2025-01-01') === '1 سنة',
    'الناتج: ' . date_diff_ar('2024-01-01', '2025-01-01')
);

$checks[] = core_smoke_check(
    'date_diff_ar شهر',
    date_diff_ar('2025-01-01', '2025-02-01') === '1 شهر',
    'الناتج: ' . date_diff_ar('2025-01-01', '2025-02-01')
);

$checks[] = core_smoke_check(
    'date_diff_ar يوم',
    date_diff_ar('2025-01-01', '2025-01-02') === '1 يوم',
    'الناتج: ' . date_diff_ar('2025-01-01', '2025-01-02')
);

$today = date('Y-m-d');
$checks[] = core_smoke_check(
    'date_diff_ar اليوم',
    date_diff_ar($today, $today) === 'اليوم',
    'الناتج: ' . date_diff_ar($today, $today)
);

$pagination = paginate(100, 10, 2, 'list.php');
$checks[] = core_smoke_check(
    'paginate السابق/التالي',
    is_string($pagination) && str_contains($pagination, 'السابق') && str_contains($pagination, 'التالي'),
    'مقتطف: ' . substr((string) $pagination, 0, 120)
);

$checks[] = core_smoke_check(
    'get_status_name paid',
    get_status_name('paid') === 'مدفوع',
    'الناتج: ' . get_status_name('paid')
);

$checks[] = core_smoke_check(
    'get_role_name employee',
    get_role_name('employee') === 'موظف',
    'الناتج: ' . get_role_name('employee')
);

$failures = 0;
echo "Core Helper Smoke Check\n";
echo str_repeat('=', 40) . "\n";
foreach ($checks as $check) {
    if (!$check['ok']) {
        $failures++;
    }
    echo ($check['ok'] ? '[OK] ' : '[FAIL] ') . $check['name'] . "\n";
    echo '  ' . $check['details'] . "\n";
}

if ($failures > 0) {
    exit(1);
}

