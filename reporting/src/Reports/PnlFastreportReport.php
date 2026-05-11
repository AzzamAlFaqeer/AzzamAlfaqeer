<?php

namespace Reporting\Reports;

class PnlFastreportReport extends PnlReport
{
    public function getType(): string
    {
        return 'pnl_fastreport';
    }

    public function getTemplateName(): string
    {
        return 'pnl_fastreport.jrxml';
    }

    public function buildOutputFileName(array $input): string
    {
        return 'pnl_fastreport_' . date('Ymd_His');
    }
}

