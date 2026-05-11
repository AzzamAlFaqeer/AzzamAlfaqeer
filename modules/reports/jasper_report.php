<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/tenant.php';
require_once __DIR__ . '/../../reporting/bootstrap.php';

use Reporting\ReportService;

require_permission('reports');

$reportType = trim((string) ($_GET['type'] ?? 'invoice'));
$invoiceId = (int) ($_GET['invoice_id'] ?? 0);
$tenantId = current_tenant_id();

$config = reporting_config();
$service = new ReportService($config);

function jasper_fallback_url(string $type): string
{
    $query = $_GET;
    unset($query['type']);

    return match ($type) {
        'ledger' => 'ledger.php?' . http_build_query(array_merge($query, ['print' => 1])),
        'trial_balance' => 'trial_balance.php?' . http_build_query(array_merge($query, ['print' => 1])),
        'invoice' => '../invoices/print.php?' . http_build_query([
            'id' => (int) ($_GET['invoice_id'] ?? 0),
            'pdf' => 1,
        ]),
        'pnl', 'pnl_stimulsoft', 'pnl_telerik', 'pnl_fastreport', 'pnl_pentaho' => '',
        'daily' => 'daily.php?' . http_build_query(array_merge($query, ['print' => 1])),
        'journal' => 'journal.php?' . http_build_query(array_merge($query, ['print' => 1])),
        'balance_sheet' => 'balance_sheet.php?' . http_build_query(array_merge($query, ['print' => 1])),
        'cash_flow' => 'cash_flow.php?' . http_build_query(array_merge($query, ['print' => 1])),
        default => 'index.php',
    };
}

$logoPath = '';
if (is_file(__DIR__ . '/../../uploads/settings/logo.png')) {
    $logoPath = realpath(__DIR__ . '/../../uploads/settings/logo.png') ?: '';
}

try {
    $payload = [
        'invoice_id' => $invoiceId,
        'tenant_id' => $tenantId,
        'account_id' => (int) ($_GET['account_id'] ?? 0),
        'date_from' => trim((string) ($_GET['date_from'] ?? '')),
        'date_to' => trim((string) ($_GET['date_to'] ?? '')),
        'printed_by' => $_SESSION['username'] ?? 'Web User',
        'logo_path' => $logoPath,
    ];

    $result = $service->generate($reportType, $payload);

    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . $result['filename'] . '"');
    readfile($result['path']);
    exit;
} catch (Throwable $e) {
    $message = strtolower($e->getMessage());
    $isJasperUnavailable = str_contains($message, 'not recognized')
        || str_contains($message, 'jasperstarter')
        || str_contains($message, 'command not found');

    if ($isJasperUnavailable) {
        $fallback = jasper_fallback_url($reportType);
        if ($fallback !== '') {
            header('Location: ' . $fallback);
            exit;
        }

        http_response_code(503);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>تعذر إنشاء PDF</title>';
        echo '<style>body{font-family:Tahoma,Arial,sans-serif;background:#f8fafc;color:#1f2937;padding:24px}.box{max-width:900px;margin:0 auto;background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:20px}.err{color:#b91c1c;font-weight:700}</style>';
        echo '</head><body><div class="box">';
        echo '<h2>تعذر إنشاء PDF الاحترافي</h2>';
        echo '<p class="err">محرك JasperStarter غير مثبت أو غير مضاف لمسار النظام (PATH).</p>';
        echo '<p>تم إيقاف الرجوع التلقائي إلى طباعة HTML لهذا التقرير حتى لا تظهر نسخة ملخبطة.</p>';
        echo '<p>الحل: ثبّت JasperStarter ثم أعد المحاولة.</p>';
        echo '</div></body></html>';
        exit;
    }

    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Failed to generate Jasper report.\n";
    echo $e->getMessage();
}
