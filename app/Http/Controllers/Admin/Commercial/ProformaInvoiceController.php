<?php

namespace App\Http\Controllers\Admin\Commercial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Commercial\ProformaInvoiceRequest;
use App\Models\Commercial\ProformaInvoice;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Proforma Invoices — made by `php artisan erp:make-crud proforma_invoices --module=Commercial`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class ProformaInvoiceController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Buyer' => 'buyer.code',
            'Order' => 'order.id',
            'PI Date' => 'pi_date',
            'Valid Until' => 'valid_until',
            'Currency' => 'currency.code',
            'Exchange Rate' => 'exchange_rate',
            'PI Total' => 'total',
            'Incoterm' => 'incoterm.code',
            'Payment Term' => 'paymentTerm.code',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ProformaInvoice::query()
            ->with(['entryuser:id,name', 'buyer', 'order', 'currency', 'incoterm', 'paymentTerm'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Proforma Invoice List')) {
            return $file;
        }

        $data['proformainvoices'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.commercial.proformainvoices.inc.table', $data)) {
            return $response;
        }

        $data['total'] = ProformaInvoice::count();

        return view('admin.commercial.proformainvoices.view', $data);
    }

    public function create()
    {
        return view('admin.commercial.proformainvoices.create', $this->lookups());
    }

    public function store(ProformaInvoiceRequest $request)
    {
        ProformaInvoice::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Proforma Invoice successfully added'];

        return $this->backTo('admin.proformainvoice.index')->withNotify($notify);
    }

    public function show(ProformaInvoice $proformainvoice)
    {
        $related = [];

        return view('admin.commercial.proformainvoices.show', compact('proformainvoice', 'related'));
    }

    public function edit(ProformaInvoice $proformainvoice)
    {
        return view('admin.commercial.proformainvoices.edit', array_merge(compact('proformainvoice'), $this->lookups($proformainvoice)));
    }

    public function update(ProformaInvoiceRequest $request, ProformaInvoice $proformainvoice)
    {
        $proformainvoice->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Proforma Invoice successfully updated'];

        return $this->backTo('admin.proformainvoice.index')->withNotify($notify);
    }

    public function destroy(ProformaInvoice $proformainvoice)
    {
        try {
            $proformainvoice->update(['deleted_id' => auth('admin')->id()]);
            $proformainvoice->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Proforma Invoice is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Proforma Invoice deleted successfully'];

        return $this->backTo('admin.proformainvoice.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?ProformaInvoice $item = null): array
    {
        return [
            'buyerOptions' => DB::table('users')
                ->whereIn('type', ['buyer', 'customer'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->buyer_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'orderOptions' => DB::table('orders')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(oid, concat(\'Order #\', id)), ifnull(concat(\' - \', (select code from users where users.id = orders.customer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'currencyOptions' => DB::table('currencies')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->currency_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'incotermOptions' => DB::table('incoterms')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->incoterm_id))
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
