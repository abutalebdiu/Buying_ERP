<?php

namespace App\Http\Controllers\Admin\Commercial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Commercial\SalesContractRequest;
use App\Models\Commercial\SalesContract;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Sales Contracts — made by `php artisan erp:make-crud sales_contracts --module=Commercial`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class SalesContractController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Buyer' => 'buyer.code',
            'Contract Date' => 'contract_on',
            'Currency' => 'currency.code',
            'Exchange Rate' => 'exchange_rate',
            'Contract Value' => 'value',
            'Tolerance (%)' => 'tolerance_pct',
            'Payment Term' => 'paymentTerm.code',
            'Expires On' => 'expires_on',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = SalesContract::query()
            ->with(['entryuser:id,name', 'buyer', 'currency', 'paymentTerm'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Sales Contract List')) {
            return $file;
        }

        $data['salescontracts'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.commercial.salescontracts.inc.table', $data)) {
            return $response;
        }

        $data['total'] = SalesContract::count();

        return view('admin.commercial.salescontracts.view', $data);
    }

    public function create()
    {
        return view('admin.commercial.salescontracts.create', $this->lookups());
    }

    public function store(SalesContractRequest $request)
    {
        SalesContract::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Sales Contract successfully added'];

        return $this->backTo('admin.salescontract.index')->withNotify($notify);
    }

    public function show(SalesContract $salescontract)
    {
        $related = [
            'sales_contract_orders' => \App\Models\Commercial\SalesContractOrder::query()->where('sales_contract_id', $salescontract->id)->latest('id')->get(),
        ];

        return view('admin.commercial.salescontracts.show', compact('salescontract', 'related'));
    }

    public function edit(SalesContract $salescontract)
    {
        return view('admin.commercial.salescontracts.edit', array_merge(compact('salescontract'), $this->lookups($salescontract)));
    }

    public function update(SalesContractRequest $request, SalesContract $salescontract)
    {
        $salescontract->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Sales Contract successfully updated'];

        return $this->backTo('admin.salescontract.index')->withNotify($notify);
    }

    public function destroy(SalesContract $salescontract)
    {
        try {
            $salescontract->update(['deleted_id' => auth('admin')->id()]);
            $salescontract->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Sales Contract is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Sales Contract deleted successfully'];

        return $this->backTo('admin.salescontract.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?SalesContract $item = null): array
    {
        return [
            'buyerOptions' => DB::table('users')
                ->whereIn('type', ['buyer', 'customer'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->buyer_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'currencyOptions' => DB::table('currencies')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->currency_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'paymentTermOptions' => DB::table('payment_terms')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->payment_term_id))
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
