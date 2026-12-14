<?php

namespace App\Http\Controllers\Admin\Account;

use App\Http\Controllers\Controller;
use App\Lib\ChartOfAccounts;
use App\Lib\Depreciation;
use App\Models\Account\LedgerAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Fixed assets and their depreciation — Step 7 of docs/accounting-plan.md.
 *
 * The screen shows every asset with what it has lost so far and what is owed
 * up to a chosen date. Running the charge posts the journal entries; a period
 * already charged is skipped rather than charged twice.
 */
class DepreciationController extends Controller
{
    public function index(Request $request)
    {
        $upTo = $request->up_to ?: date('Y-m-t');

        $assets = DB::table('assets')->orderByDesc('id')->get();

        $rows = $assets->map(function ($asset) use ($upTo) {
            $cost = round((float) $asset->price * max(1, (float) ($asset->qty ?: 1)), 2);

            return [
                'asset'   => $asset,
                'cost'    => $cost,
                'charged' => round((float) $asset->accumulated_depreciation, 2),
                'book'    => round($cost - (float) $asset->accumulated_depreciation, 2),
                'due'     => Depreciation::dueFor($asset, $upTo),
            ];
        });

        return view('admin.accounts.depreciation.index', [
            'rows'     => $rows,
            // The table shows a page; the totals above it and the recent-charges lookup still read every asset.
            'pageRows' => \App\Lib\PageOf::collection($request, $rows),
            'upTo'     => $upTo,
            'accounts' => LedgerAccount::postable()->where('subtype', 'Fixed Asset')
                ->where('code', '!=', ChartOfAccounts::ACCUM_DEPRECIATION)->orderBy('code')->get(),
            'methods'  => ['None', Depreciation::STRAIGHT, Depreciation::REDUCING],
            'totals'   => [
                'cost'    => round((float) $rows->sum('cost'), 2),
                'charged' => round((float) $rows->sum('charged'), 2),
                'book'    => round((float) $rows->sum('book'), 2),
                'due'     => round((float) $rows->sum(fn ($r) => $r['due']['amount']), 2),
            ],
            'runs'     => DB::table('depreciation_runs')->orderByDesc('id')->limit(20)->get(),
        ]);
    }

    /** Set how an asset loses value. */
    public function update(Request $request, int $asset)
    {
        $data = $request->validate([
            'ledger_account_id'   => ['nullable', Rule::exists('ledger_accounts', 'id')->where('is_group', 0)],
            'depreciation_method' => ['required', Rule::in(['None', Depreciation::STRAIGHT, Depreciation::REDUCING])],
            'rate'                => 'nullable|numeric|min:0|max:100',
            'useful_life'         => 'nullable|integer|min:1|max:100',
            'salvage_value'       => 'nullable|numeric|min:0',
        ], [], ['ledger_account_id' => 'asset account', 'useful_life' => 'useful life']);

        if ($data['depreciation_method'] === Depreciation::STRAIGHT && !($data['useful_life'] ?? null)) {
            return back()->withNotify([['error', 'Straight line needs a useful life in years.']]);
        }

        if ($data['depreciation_method'] === Depreciation::REDUCING && !((float) ($data['rate'] ?? 0) > 0)) {
            return back()->withNotify([['error', 'Reducing balance needs a rate per cent a year.']]);
        }

        $fields = [
            'ledger_account_id'   => $data['ledger_account_id'] ?? null,
            'depreciation_method' => $data['depreciation_method'],
            'rate'                => round((float) ($data['rate'] ?? 0), 2),
            'useful_life'         => $data['useful_life'] ?? null,
            'salvage_value'       => round((float) ($data['salvage_value'] ?? 0), 2),
        ];

        $model = \App\Models\Report\Asset::findOrFail($asset);

        // Which class an asset sits in is where its cost was booked. Moving it has to restate that entry,
        // so it goes through the model; and once the asset has been sold the disposal entry has been written
        // against the old class, so it can no longer move. Plain depreciation settings are not a money change
        // and stay a direct update, so a closed year does not stop anyone configuring them.
        if ((int) $fields['ledger_account_id'] !== (int) $model->ledger_account_id) {
            if ($model->disposed_at) {
                return back()->withNotify([['error', 'This asset has been disposed of, so the account it is carried in can no longer change.']]);
            }

            $model->update($fields);
        } else {
            DB::table('assets')->where('id', $asset)->update($fields + ['updated_at' => now()]);
        }

        return back()->withNotify([['success', 'Asset updated']]);
    }

    public function run(Request $request)
    {
        $request->validate(['up_to' => ['required', 'date', new \App\Rules\OpenFinancialYear]], [], ['up_to' => 'date']);

        $charged = Depreciation::run($request->up_to, $request->asset_id ?: null);

        if (!$charged) {
            return back()->withNotify([['info', 'Nothing was due up to that date.']]);
        }

        $total = number_format(array_sum(array_column($charged, 'amount')), 2);

        return back()->withNotify([['success', count($charged) . ' asset(s) depreciated, ' . $total . ' in total']]);
    }

    public function dispose(Request $request, int $asset)
    {
        $request->validate([
            'date'       => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'received'   => 'required|numeric|min:0',
            'account_id' => 'nullable|exists:accounts,id',
        ]);

        $result = Depreciation::dispose($asset, $request->date, round((float) $request->received, 2), $request->account_id);

        $what = $result['gain'] >= 0 ? 'gain' : 'loss';

        return back()->withNotify([['success',
            'Asset disposed of — written down value ' . number_format($result['written_down'], 2)
            . ', ' . $what . ' of ' . number_format(abs($result['gain']), 2)]]);
    }
}
