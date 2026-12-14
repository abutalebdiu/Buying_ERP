<?php

namespace App\Http\Controllers\Admin\Realization;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Realization\CommissionInvoiceRequest;
use App\Models\Realization\CommissionInvoice;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Commission Invoices — made by `php artisan erp:make-crud commission_invoices --module=Realization`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CommissionInvoiceController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Bill To (Payer)' => 'payer.code',
            'Order' => 'order.id',
            'Shipment' => 'shipment.code',
            'Invoice Date' => 'invoice_on',
            'Due Date' => 'due_on',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = CommissionInvoice::query()
            ->with(['entryuser:id,name', 'payer', 'order', 'shipment'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Commission Invoice List')) {
            return $file;
        }

        $data['commissioninvoices'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.realization.commissioninvoices.inc.table', $data)) {
            return $response;
        }

        $data['total'] = CommissionInvoice::count();

        return view('admin.realization.commissioninvoices.view', $data);
    }

    public function create()
    {
        return view('admin.realization.commissioninvoices.create', $this->lookups());
    }

    public function store(CommissionInvoiceRequest $request)
    {
        CommissionInvoice::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Commission Invoice successfully added'];

        return $this->backTo('admin.commissioninvoice.index')->withNotify($notify);
    }

    public function show(CommissionInvoice $commissioninvoice)
    {
        $related = [
            'commission_receipt_allocations' => \App\Models\Realization\CommissionReceiptAllocation::query()->where('commission_invoice_id', $commissioninvoice->id)->latest('id')->get(),
            'credit_debit_notes' => \App\Models\Claim\CreditDebitNote::query()->where('commission_invoice_id', $commissioninvoice->id)->latest('id')->get(),
        ];

        return view('admin.realization.commissioninvoices.show', compact('commissioninvoice', 'related'));
    }

    public function edit(CommissionInvoice $commissioninvoice)
    {
        return view('admin.realization.commissioninvoices.edit', array_merge(compact('commissioninvoice'), $this->lookups($commissioninvoice)));
    }

    public function update(CommissionInvoiceRequest $request, CommissionInvoice $commissioninvoice)
    {
        $commissioninvoice->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Commission Invoice successfully updated'];

        return $this->backTo('admin.commissioninvoice.index')->withNotify($notify);
    }

    public function destroy(CommissionInvoice $commissioninvoice)
    {
        try {
            $commissioninvoice->update(['deleted_id' => auth('admin')->id()]);
            $commissioninvoice->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Commission Invoice is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Commission Invoice deleted successfully'];

        return $this->backTo('admin.commissioninvoice.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?CommissionInvoice $item = null): array
    {
        return [
            'payerOptions' => DB::table('users')
                ->whereIn('type', ['buyer', 'customer', 'factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->payer_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'orderOptions' => DB::table('orders')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(oid, concat(\'Order #\', id)), ifnull(concat(\' - \', (select code from users where users.id = orders.customer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'shipmentOptions' => DB::table('shipments')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->shipment_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = shipments.buyer_id)), \'\'), ifnull(concat(\' (\', bl_no, \')\'), \'\'))) as label')])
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
