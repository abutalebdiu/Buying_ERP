<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Lib\TrialBalance;
use App\Traits\PrintTrait;
use App\Traits\ProcessByDate;
use Illuminate\Http\Request;

/**
 * The trial balance — Step 5 of docs/accounting-plan.md.
 *
 * Two toggles: whether to show the group rows, and whether to show accounts
 * that did nothing. Both only change what is listed, never what is added up —
 * the totals always come from every leaf account.
 */
class TrialBalanceController extends Controller
{
    use ProcessByDate, PrintTrait;

    public function trialbalance(Request $request)
    {
        [$from, $to] = array_map(fn ($d) => substr($d, 0, 10), $this->processByDateRange($request));

        $options = [
            'leaves' => $request->boolean('leaves'),
            'used'   => !$request->has('show_all'),
        ];

        $data = [
            'range_date' => $from . 'to' . $to,
            'report'     => TrialBalance::build($from, $to, $options),
            'options'    => $options,
        ];

        if ($request->print_type) {
            return $this->print($request, 'trialbalance', $data);
        }

        return view('report.trialbalance.index', $data);
    }
}
