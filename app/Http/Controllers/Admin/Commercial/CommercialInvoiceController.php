<?php

namespace App\Http\Controllers\Admin\Commercial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Commercial\CommercialInvoiceRequest;
use App\Models\Commercial\CommercialInvoice;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Commercial Invoices — made by `php artisan erp:make-crud commercial_invoices --module=Commercial`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CommercialInvoiceController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Shipment' => 'shipment.code',
            'Export LC' => 'lc.lc_no',
            'Sales Contract' => 'salesContract.code',
            'Invoice Date' => 'ci_date',
            'Currency' => 'currency.code',
            'Exchange Rate' => 'exchange_rate',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = CommercialInvoice::query()
            ->with(['entryuser:id,name', 'shipment', 'lc', 'salesContract', 'currency'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Commercial Invoice List')) {
            return $file;
        }

        $data['commercialinvoices'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.commercial.commercialinvoices.inc.table', $data)) {
            return $response;
        }

        $data['total'] = CommercialInvoice::count();

        return view('admin.commercial.commercialinvoices.view', $data);
    }

    public function create()
    {
        return view('admin.commercial.commercialinvoices.create', $this->lookups());
    }

    public function store(CommercialInvoiceRequest $request)
    {
        CommercialInvoice::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Commercial Invoice successfully added'];

        return $this->backTo('admin.commercialinvoice.index')->withNotify($notify);
    }

    public function show(CommercialInvoice $commercialinvoice)
    {
        $related = [
            'ci_lines' => \App\Models\Commercial\CiLine::query()->where('commercial_invoice_id', $commercialinvoice->id)->latest('id')->get(),
            'exp_forms' => \App\Models\Commercial\ExpForm::query()->where('commercial_invoice_id', $commercialinvoice->id)->latest('id')->get(),
            'bill_submissions' => \App\Models\Realization\BillSubmission::query()->where('commercial_invoice_id', $commercialinvoice->id)->latest('id')->get(),
            'realizations' => \App\Models\Realization\Realization::query()->where('commercial_invoice_id', $commercialinvoice->id)->latest('id')->get(),
        ];

        return view('admin.commercial.commercialinvoices.show', compact('commercialinvoice', 'related'));
    }

    public function edit(CommercialInvoice $commercialinvoice)
    {
        return view('admin.commercial.commercialinvoices.edit', array_merge(compact('commercialinvoice'), $this->lookups($commercialinvoice)));
    }

    public function update(CommercialInvoiceRequest $request, CommercialInvoice $commercialinvoice)
    {
        $commercialinvoice->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Commercial Invoice successfully updated'];

        return $this->backTo('admin.commercialinvoice.index')->withNotify($notify);
    }

    public function destroy(CommercialInvoice $commercialinvoice)
    {
        try {
            $commercialinvoice->update(['deleted_id' => auth('admin')->id()]);
            $commercialinvoice->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Commercial Invoice is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Commercial Invoice deleted successfully'];

        return $this->backTo('admin.commercialinvoice.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?CommercialInvoice $item = null): array
    {
        return [
            'shipmentOptions' => DB::table('shipments')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->shipment_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = shipments.buyer_id)), \'\'), ifnull(concat(\' (\', bl_no, \')\'), \'\'))) as label')])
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
