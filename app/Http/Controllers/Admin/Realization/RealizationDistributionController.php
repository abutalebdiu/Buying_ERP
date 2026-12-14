<?php

namespace App\Http\Controllers\Admin\Realization;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Realization\RealizationDistributionRequest;
use App\Models\Realization\RealizationDistribution;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Money Shared Out — made by `php artisan erp:make-crud realization_distributions --module=Realization`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class RealizationDistributionController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Export Money' => 'realization.code',
            'Goes To' => 'head',
            'Bank Account' => 'account.title',
            'Amount' => 'amount',
            'Commission Invoice' => 'commissionInvoice.code',
            'Factory Payable' => 'factoryPayable.code',
            'BTB Bill' => 'btbAcceptance.id',
            'Packing Credit / EDF' => 'exportLoan.code',
            'Remarks' => 'remarks',
        ];
    }

    public function index(Request $request)
    {
        $query = RealizationDistribution::query()
            ->with(['realization', 'account', 'commissionInvoice', 'factoryPayable', 'btbAcceptance', 'exportLoan'])
            ->latest();

        $this->applySearch($request, $query, ['remarks']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Money Share List')) {
            return $file;
        }

        $data['realizationdistributions'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.realization.realizationdistributions.inc.table', $data)) {
            return $response;
        }

        $data['total'] = RealizationDistribution::count();

        return view('admin.realization.realizationdistributions.view', $data);
    }

    public function create()
    {
        return view('admin.realization.realizationdistributions.create', $this->lookups());
    }

    public function store(RealizationDistributionRequest $request)
    {
        RealizationDistribution::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Money Share successfully added'];

        return $this->backTo('admin.realizationdistribution.index')->withNotify($notify);
    }

    public function show(RealizationDistribution $realizationdistribution)
    {
        $related = [];

        return view('admin.realization.realizationdistributions.show', compact('realizationdistribution', 'related'));
    }

    public function edit(RealizationDistribution $realizationdistribution)
    {
        return view('admin.realization.realizationdistributions.edit', array_merge(compact('realizationdistribution'), $this->lookups($realizationdistribution)));
    }

    public function update(RealizationDistributionRequest $request, RealizationDistribution $realizationdistribution)
    {
        $realizationdistribution->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Money Share successfully updated'];

        return $this->backTo('admin.realizationdistribution.index')->withNotify($notify);
    }

    public function destroy(RealizationDistribution $realizationdistribution)
    {
        try {
            $realizationdistribution->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Money Share is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Money Share deleted successfully'];

        return $this->backTo('admin.realizationdistribution.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?RealizationDistribution $item = null): array
    {
        return [
            'realizationOptions' => DB::table('realizations')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->realization_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from commercial_invoices where commercial_invoices.id = realizations.commercial_invoice_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'accountOptions' => DB::table('accounts')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->account_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(bank_name, title), ifnull(concat(\' - \', account_number), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'commissionInvoiceOptions' => DB::table('commission_invoices')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->commission_invoice_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = commission_invoices.payer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'factoryPayableOptions' => DB::table('factory_payables')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->factory_payable_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(code, \'\'), ifnull(concat(\' - \', (select code from users where users.id = factory_payables.factory_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'btbAcceptanceOptions' => DB::table('btb_acceptances')
                ->orderBy('id')->get(['id', DB::raw('(concat(bill_no, ifnull(concat(\' - \', (select btb_no from btb_lcs where btb_lcs.id = btb_acceptances.btb_lc_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'exportLoanOptions' => DB::table('export_loans')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->export_loan_id))
                ->orderBy('id')->get(['id', DB::raw('(code) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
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
