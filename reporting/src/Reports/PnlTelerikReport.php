<?php

namespace Reporting\Reports;

class PnlTelerikReport extends PnlReport
{
    public function getType(): string
    {
        return 'pnl_telerik';
    }

    public function getTemplateName(): string
    {
        return 'pnl_telerik.jrxml';
    }

    public function buildOutputFileName(array $input): string
    {
        return 'pnl_telerik_' . date('Ymd_His');
    }
}

