<?php

require_once __DIR__ . '/../reporting/bootstrap.php';
require_once __DIR__ . '/../includes/tenant.php';

use Reporting\ReportService;

$invoiceId = isset($argv[1]) ? (int) $argv[1] : 0;
$tenantId = isset($argv[2]) ? (int) $argv[2] : 1;

if ($invoiceId <= 0) {
    fwrite(STDERR, "Usage: php scripts/generate_invoice_report.php <invoice_id> [tenant_id]\n");
    exit(1);
}

$service = new ReportService(reporting_config());

try {
    $result = $service->generate('invoice', [
        'invoice_id' => $invoiceId,
        'tenant_id' => $tenantId,
        'printed_by' => 'CLI',
        'logo_path' => '',
    ]);

    echo "Report generated successfully:\n";
    echo $result['path'] . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, "Report generation failed:\n" . $e->getMessage() . PHP_EOL);
    exit(1);
}

