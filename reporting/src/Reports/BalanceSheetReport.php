<?php

namespace Reporting\Reports;

class BalanceSheetReport extends AbstractReport
{
    public function getType(): string
    {
        return 'balance_sheet';
    }

    public function getTemplateName(): string
    {
        return 'balance_sheet.jrxml';
    }

    public function validateParameters(array $input): void
    {
        $this->requireInt($input, 'tenant_id');
    }

    public function buildParameters(array $input): array
    {
        return [
            'P_TENANT_ID' => $this->requireInt($input, 'tenant_id'),
            'P_DATE_TO' => $this->optionalString($input, 'date_to'),
            'P_PRINTED_BY' => $this->optionalString($input, 'printed_by', 'System'),
        ];
    }

    public function buildOutputFileName(array $input): string
    {
        return 'balance_sheet_' . date('Ymd_His');
    }
}
