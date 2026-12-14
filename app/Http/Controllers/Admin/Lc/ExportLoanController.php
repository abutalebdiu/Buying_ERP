<?php

namespace App\Http\Controllers\Admin\Lc;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Lc\ExportLoanRequest;
use App\Models\Lc\ExportLoan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Packing Credit & EDF — made by `php artisan erp:make-crud export_loans --module=Lc`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class ExportLoanController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Bank Limit' => 'bankFacility.id',
            'Export LC' => 'lc.lc_no',
            'Sales Contract' => 'salesContract.code',
            'Disbursed On' => 'disbursed_on',
            'Loan Amount' => 'amount',
            'Currency' => 'currency.code',
            'Rate to BDT' => 'exchange_rate',
            'Interest %' => 'interest_rate',
            'Due On' => 'due_on',
            'Adjusted from Proceeds' => 'adjusted_amount',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ExportLoan::query()
            ->with(['entryuser:id,name', 'bankFacility', 'lc', 'salesContract', 'currency'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Export Loan List')) {
            return $file;
        }

        $data['exportloans'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.lc.exportloans.inc.table', $data)) {
            return $response;
        }

        $data['total'] = ExportLoan::count();

        return view('admin.lc.exportloans.view', $data);
    }

    public function create()
    {
        return view('admin.lc.exportloans.create', $this->lookups());
    }

    public function store(ExportLoanRequest $request)
    {
        ExportLoan::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active', 'base_amount' => round((float) $request->input('amount', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Export Loan successfully added'];

        return $this->backTo('admin.exportloan.index')->withNotify($notify);
    }

    public function show(ExportLoan $exportloan)
    {
        $related = [];

        return view('admin.lc.exportloans.show', compact('exportloan', 'related'));
    }

    public function edit(ExportLoan $exportloan)
    {
        return view('admin.lc.exportloans.edit', array_merge(compact('exportloan'), $this->lookups($exportloan)));
    }

    public function update(ExportLoanRequest $request, ExportLoan $exportloan)
    {
        $exportloan->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id(), 'base_amount' => round((float) $request->input('amount', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Export Loan successfully updated'];

        return $this->backTo('admin.exportloan.index')->withNotify($notify);
    }

    public function destroy(ExportLoan $exportloan)
    {
        try {
            $exportloan->update(['deleted_id' => auth('admin')->id()]);
            $exportloan->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Export Loan is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Export Loan deleted successfully'];

        return $this->backTo('admin.exportloan.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?ExportLoan $item = null): array
    {
        return [
            'bankFacilityOptions' => DB::table('bank_facilities')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->bank_facility_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(bank_name, \'\'), \' - \', upper(ifnull(facility_type, \'\')))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'lcOptions' => DB::table('lcs')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->lc_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(lc_no, ifnull(concat(\' - \', (select code from users where users.id = lcs.buyer_id)), \'\'), if(is_own = 1, \'\', \' (factory)\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'salesContractOptions' => DB::table('sales_contracts')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->sales_contract_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = sales_contracts.buyer_id)), \'\'))) as label')])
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
