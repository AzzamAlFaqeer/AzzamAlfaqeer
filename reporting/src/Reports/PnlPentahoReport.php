<?php

namespace Reporting\Reports;

class PnlPentahoReport extends PnlReport
{
    public function getType(): string
    {
        return 'pnl_pentaho';
    }

    public function getTemplateName(): string
    {
        return 'pnl_pentaho.jrxml';
    }

    public function buildOutputFileName(array $input): string
    {
        return 'pnl_pentaho_' . date('Ymd_His');
    }
}

