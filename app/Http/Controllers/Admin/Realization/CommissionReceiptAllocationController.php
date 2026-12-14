<?php

namespace App\Http\Controllers\Admin\Realization;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Realization\CommissionReceiptAllocationRequest;
use App\Models\Realization\CommissionReceiptAllocation;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Invoices Paid — made by `php artisan erp:make-crud commission_receipt_allocations --module=Realization`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CommissionReceiptAllocationController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Money Received' => 'commissionReceipt.code',
            'Commission Invoice' => 'commissionInvoice.code',
            'Amount Set Against' => 'amount',
        ];
    }

    public function index(Request $request)
    {
        $query = CommissionReceiptAllocation::query()
            ->with(['commissionReceipt', 'commissionInvoice'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Invoice Paid List')) {
            return $file;
        }

        $data['commissionreceiptallocations'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.realization.commissionreceiptallocations.inc.table', $data)) {
            return $response;
        }

        $data['total'] = CommissionReceiptAllocation::count();

        return view('admin.realization.commissionreceiptallocations.view', $data);
    }

    public function create()
    {
        return view('admin.realization.commissionreceiptallocations.create', $this->lookups());
    }

    public function store(CommissionReceiptAllocationRequest $request)
    {
        CommissionReceiptAllocation::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Invoice Paid successfully added'];

        return $this->backTo('admin.commissionreceiptallocation.index')->withNotify($notify);
    }

    public function show(CommissionReceiptAllocation $commissionreceiptallocation)
    {
        $related = [];

        return view('admin.realization.commissionreceiptallocations.show', compact('commissionreceiptallocation', 'related'));
    }

    public function edit(CommissionReceiptAllocation $commissionreceiptallocation)
    {
        return view('admin.realization.commissionreceiptallocations.edit', array_merge(compact('commissionreceiptallocation'), $this->lookups($commissionreceiptallocation)));
    }

    public function update(CommissionReceiptAllocationRequest $request, CommissionReceiptAllocation $commissionreceiptallocation)
    {
        $commissionreceiptallocation->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Invoice Paid successfully updated'];

        return $this->backTo('admin.commissionreceiptallocation.index')->withNotify($notify);
    }

    public function destroy(CommissionReceiptAllocation $commissionreceiptallocation)
    {
        try {
            $commissionreceiptallocation->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Invoice Paid is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Invoice Paid deleted successfully'];

        return $this->backTo('admin.commissionreceiptallocation.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?CommissionReceiptAllocation $item = null): array
    {
        return [
            'commissionReceiptOptions' => DB::table('commission_receipts')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->commission_receipt_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = commission_receipts.payer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'commissionInvoiceOptions' => DB::table('commission_invoices')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->commission_invoice_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = commission_invoices.payer_id)), \'\'))) as label')])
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
