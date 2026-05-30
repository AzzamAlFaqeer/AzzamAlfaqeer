<?php

declare(strict_types=1);

function annual_closing_required_sample_count_from_lines(int $totalLines): int
{
    $totalLines = max(0, $totalLines);
    return max((int) ceil($totalLines * 0.10), 3);
}

function annual_closing_is_sample_review_success(int $reviewedCount, int $failedCount, int $requiredCount): bool
{
    return $reviewedCount >= max(0, $requiredCount) && $failedCount === 0;
}

function annual_closing_can_final_approve(array $conditions): array
{
    $labels = [
        'post_close_backup' => 'نسخة ما بعد الإقفال',
        'test_tenant' => 'نسخة الاختبار',
        'restore_test' => 'اختبار استعادة النسخة الاحتياطية',
        'sample_review' => 'مراجعة العينات',
        'uat' => 'اختبار قبول الأعمال',
    ];

    $missing = [];
    foreach ($labels as $key => $label) {
        if (empty($conditions[$key])) {
            $missing[] = $label;
        }
    }

    return [
        'ok' => empty($missing),
        'missing' => $missing,
    ];
}

