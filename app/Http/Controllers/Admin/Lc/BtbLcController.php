<?php

namespace App\Http\Controllers\Admin\Lc;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Lc\BtbLcRequest;
use App\Models\Lc\BtbLc;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * BTB LCs — made by `php artisan erp:make-crud btb_lcs --module=Lc`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class BtbLcController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'BTB LC No.' => 'btb_no',
            'Master LC' => 'masterLc.lc_no',
            'Sales Contract' => 'salesContract.code',
            'Supplier (Beneficiary)' => 'supplier.code',
            'Our Bank Account' => 'account.title',
            'Currency' => 'currency.code',
            'Rate to BDT' => 'exchange_rate',
            'BTB Amount' => 'amount',
            'Margin %' => 'margin_pct',
            'Opening Date' => 'issued_on',
            'Expiry Date' => 'expires_on',
            'Usance Days' => 'usance_days',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = BtbLc::query()
            ->with(['entryuser:id,name', 'masterLc', 'salesContract', 'supplier', 'account', 'currency'])
            ->latest();

        $this->applySearch($request, $query, ['btb_no']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'BTB LC List')) {
            return $file;
        }

        $data['btblcs'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.lc.btblcs.inc.table', $data)) {
            return $response;
        }

        $data['total'] = BtbLc::count();

        return view('admin.lc.btblcs.view', $data);
    }

    public function create()
    {
        return view('admin.lc.btblcs.create', $this->lookups());
    }

    public function store(BtbLcRequest $request)
    {
        BtbLc::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active', 'base_amount' => round((float) $request->input('amount', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'BTB LC successfully added'];

        return $this->backTo('admin.btblc.index')->withNotify($notify);
    }

    public function show(BtbLc $btblc)
    {
        $related = [
            'btb_acceptances' => \App\Models\Lc\BtbAcceptance::query()->where('btb_lc_id', $btblc->id)->latest('id')->get(),
        ];

        return view('admin.lc.btblcs.show', compact('btblc', 'related'));
    }

    public function edit(BtbLc $btblc)
    {
        return view('admin.lc.btblcs.edit', array_merge(compact('btblc'), $this->lookups($btblc)));
    }

    public function update(BtbLcRequest $request, BtbLc $btblc)
    {
        $btblc->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id(), 'base_amount' => round((float) $request->input('amount', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'BTB LC successfully updated'];

        return $this->backTo('admin.btblc.index')->withNotify($notify);
    }

    public function destroy(BtbLc $btblc)
    {
        try {
            $btblc->update(['deleted_id' => auth('admin')->id()]);
            $btblc->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This BTB LC is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'BTB LC deleted successfully'];

        return $this->backTo('admin.btblc.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?BtbLc $item = null): array
    {
        return [
            'masterLcOptions' => DB::table('lcs')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->master_lc_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(lc_no, ifnull(concat(\' - \', (select code from users where users.id = lcs.buyer_id)), \'\'), if(is_own = 1, \'\', \' (factory)\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'salesContractOptions' => DB::table('sales_contracts')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->sales_contract_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = sales_contracts.buyer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'supplierOptions' => DB::table('users')
                ->whereIn('type', ['supplier', 'factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->supplier_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'accountOptions' => DB::table('accounts')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->account_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(bank_name, title), ifnull(concat(\' - \', account_number), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'currencyOptions' => DB::table('currencies')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->currency_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
        ];
    }

    /** After saving, go back to the page the form was opened from, if it is a page of this admin panel. */
    protected function backTo(string $route)
    {
        $to = (string) request('return_to');

        if (str_starts_with($to, '/admin/') && ! str_contains($to, '//')) {
            return redirect($to);
        }

        return to_route($route);
    }
}
