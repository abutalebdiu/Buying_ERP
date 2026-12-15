<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Lib\GeneralLedger;
use App\Models\Account\LedgerAccount;
use App\Traits\PrintTrait;
use App\Traits\ProcessByDate;
use Illuminate\Http\Request;

/** The general ledger of one account; the other reports drill down to it. */
class GeneralLedgerController extends Controller
{
    use ProcessByDate, PrintTrait;

    public function generalledger(Request $request)
    {
        $request->validate(['account' => 'nullable|integer']);

        [$from, $to] = array_map(fn ($d) => substr($d, 0, 10), $this->processByDateRange($request));

        $account = $request->account ? LedgerAccount::findOrFail($request->account) : null;

        $data = [
            'range_date' => $from . 'to' . $to,
            'report'     => $account ? GeneralLedger::build($account, $from, $to) : null,
            'report_title'   => 'General Ledger',
            'report_filters' => $account ? ['Account' => $account->code . ' ' . $account->name] : [],
        ];

        if ($account && $request->print_type) {
            return $this->print($request, 'generalledger', $data);
        }

        return view('report.generalledger.index', $data + ['accounts' => LedgerAccount::tree()]);
    }
}
