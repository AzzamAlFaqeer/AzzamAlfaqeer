<?php

namespace Reporting\Reports;

class PnlStimulsoftReport extends PnlReport
{
    public function getType(): string
    {
        return 'pnl_stimulsoft';
    }

    public function getTemplateName(): string
    {
        return 'pnl_stimulsoft.jrxml';
    }

    public function buildOutputFileName(array $input): string
    {
        return 'pnl_stimulsoft_' . date('Ymd_His');
    }
}

