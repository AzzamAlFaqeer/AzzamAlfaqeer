<?php

namespace Reporting;

use InvalidArgumentException;
use Reporting\Contracts\ReportDefinitionInterface;
use Reporting\Reports\InvoiceReport;
use Reporting\Reports\LedgerReport;
use Reporting\Reports\TrialBalanceReport;
use Reporting\Reports\PnlReport;
use Reporting\Reports\PnlStimulsoftReport;
use Reporting\Reports\PnlTelerikReport;
use Reporting\Reports\PnlFastreportReport;
use Reporting\Reports\PnlPentahoReport;
use Reporting\Reports\DailyReport;
use Reporting\Reports\JournalReport;
use Reporting\Reports\BalanceSheetReport;
use Reporting\Reports\CashFlowReport;

class ReportFactory
{
    public static function make(string $type): ReportDefinitionInterface
    {
        return match (strtolower(trim($type))) {
            'invoice' => new InvoiceReport(),
            'ledger' => new LedgerReport(),
            'trial_balance' => new TrialBalanceReport(),
            'pnl' => new PnlReport(),
            'pnl_stimulsoft' => new PnlStimulsoftReport(),
            'pnl_telerik' => new PnlTelerikReport(),
            'pnl_fastreport' => new PnlFastreportReport(),
            'pnl_pentaho' => new PnlPentahoReport(),
            'daily' => new DailyReport(),
            'journal' => new JournalReport(),
            'balance_sheet' => new BalanceSheetReport(),
            'cash_flow' => new CashFlowReport(),
            default => throw new InvalidArgumentException("Unsupported report type: {$type}"),
        };
    }
}
