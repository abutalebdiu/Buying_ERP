<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\TaxRateRequest;
use App\Models\Finance\TaxRate;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Tax Rates — made by `php artisan erp:make-crud tax_rates --module=Finance`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class TaxRateController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Tax Type' => 'tax_type',
            'Name' => 'name',
            'Rate' => 'rate',
            'Effective From' => 'effective_from',
            'Effective To' => 'effective_to',
            'Ledger Account' => 'ledgerAccount.code',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = TaxRate::query()
            ->with(['entryuser:id,name', 'ledgerAccount'])
            ->latest();

        $this->applySearch($request, $query, ['name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Tax Rate List')) {
            return $file;
        }

        $data['taxrates'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.finance.taxrates.inc.table', $data)) {
            return $response;
        }

        $data['total'] = TaxRate::count();

        return view('admin.finance.taxrates.view', $data);
    }

    public function create()
    {
        return view('admin.finance.taxrates.create', $this->lookups());
    }

    public function store(TaxRateRequest $request)
    {
        TaxRate::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Tax Rate successfully added'];

        return to_route('admin.taxrate.index')->withNotify($notify);
    }

    public function show(TaxRate $taxrate)
    {
        return view('admin.finance.taxrates.show', compact('taxrate'));
    }

    public function edit(TaxRate $taxrate)
    {
        return view('admin.finance.taxrates.edit', array_merge(compact('taxrate'), $this->lookups($taxrate)));
    }

    public function update(TaxRateRequest $request, TaxRate $taxrate)
    {
        $taxrate->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Tax Rate successfully updated'];

        return to_route('admin.taxrate.index')->withNotify($notify);
    }

    public function destroy(TaxRate $taxrate)
    {
        try {
            $taxrate->update(['deleted_id' => auth('admin')->id()]);
            $taxrate->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Tax Rate is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Tax Rate deleted successfully'];

        return to_route('admin.taxrate.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?TaxRate $item = null): array
    {
        return [
            'ledgerAccountOptions' => DB::table('ledger_accounts')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->ledger_account_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
        ];
    }
}
