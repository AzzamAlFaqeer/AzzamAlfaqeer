<?php

namespace Reporting\Reports;

class DailyReport extends AbstractReport
{
    public function getType(): string
    {
        return 'daily';
    }

    public function getTemplateName(): string
    {
        return 'daily.jrxml';
    }

    public function validateParameters(array $input): void
    {
        $this->requireInt($input, 'tenant_id');
    }

    public function buildParameters(array $input): array
    {
        return [
            'P_TENANT_ID' => $this->requireInt($input, 'tenant_id'),
            'P_DATE_FROM' => $this->optionalString($input, 'date_from'),
            'P_DATE_TO' => $this->optionalString($input, 'date_to'),
            'P_PRINTED_BY' => $this->optionalString($input, 'printed_by', 'System'),
        ];
    }

    public function buildOutputFileName(array $input): string
    {
        return 'daily_' . date('Ymd_His');
    }
}
