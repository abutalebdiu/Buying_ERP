<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Lib\FinancialStatements;
use App\Lib\ProfitLoss;
use App\Traits\PrintTrait;
use App\Traits\ProcessByDate;
use Illuminate\Http\Request;

/**
 * The balance sheet and the income statement — Step 6 of
 * docs/accounting-plan.md.
 *
 * The income statement carries the old Profit & Loss figure beside its own on
 * purpose. They are worked out two completely different ways — one from the
 * journal, one from the source tables — so if they ever disagree, one of them
 * has a bug and the screen says so rather than letting it pass.
 */
class FinancialStatementController extends Controller
{
    use ProcessByDate, PrintTrait;

    public function balancesheet(Request $request)
    {
        [, $to] = array_map(fn ($d) => substr($d, 0, 10), $this->processByDateRange($request));

        $asAt = $request->as_at ?: $to;

        $data = [
            'range_date' => $asAt . 'to' . $asAt,
            'report'     => FinancialStatements::balanceSheet($asAt, $request->compare),
        ];

        if ($request->print_type) {
            return $this->print($request, 'balancesheet', $data);
        }

        return view('report.statements.balancesheet', $data);
    }

    public function incomestatement(Request $request)
    {
        [$from, $to] = array_map(fn ($d) => substr($d, 0, 10), $this->processByDateRange($request));

        $report = FinancialStatements::incomeStatement($from, $to, !$request->has('no_compare'));
        $legacy = ProfitLoss::build($from, $to);

        // A hand-written entry is invisible to the Profit & Loss report, which
        // reads the source tables. That is not a disagreement, so it is taken
        // off before the two are compared — and shown, so nothing is hidden.
        $manual = FinancialStatements::manualProfitEffect($from, $to);

        $data = [
            'range_date' => $from . 'to' . $to,
            'report'     => $report,
            'legacy'     => $legacy,
            'manual'     => $manual,
            'agrees'     => abs($report['net_profit'] - $manual - $legacy['net']) < 0.005,
        ];

        if ($request->print_type) {
            return $this->print($request, 'incomestatement', $data);
        }

        return view('report.statements.income', $data);
    }
}
