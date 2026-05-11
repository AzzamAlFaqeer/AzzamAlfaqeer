<?php

namespace Reporting\Reports;

class InvoiceReport extends AbstractReport
{
    public function getType(): string
    {
        return 'invoice';
    }

    public function getTemplateName(): string
    {
        return 'invoice.jrxml';
    }

    public function validateParameters(array $input): void
    {
        $this->requireInt($input, 'invoice_id');
        $this->requireInt($input, 'tenant_id');
    }

    public function buildParameters(array $input): array
    {
        return [
            'P_INVOICE_ID' => $this->requireInt($input, 'invoice_id'),
            'P_TENANT_ID' => $this->requireInt($input, 'tenant_id'),
            'P_PRINTED_BY' => $this->optionalString($input, 'printed_by', 'System'),
            'P_LOGO_PATH' => $this->optionalString($input, 'logo_path'),
        ];
    }

    public function buildOutputFileName(array $input): string
    {
        $invoiceId = $this->requireInt($input, 'invoice_id');
        return 'invoice_' . $invoiceId . '_' . date('Ymd_His');
    }
}

