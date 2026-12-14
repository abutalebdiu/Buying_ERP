<?php

namespace App\Http\Controllers\Admin\Realization;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Realization\CommissionReceiptRequest;
use App\Models\Realization\CommissionReceipt;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Commission Received — made by `php artisan erp:make-crud commission_receipts --module=Realization`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CommissionReceiptController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Received From' => 'payer.code',
            'Into Bank Account' => 'account.title',
            'Received On' => 'received_on',
            'Currency' => 'currency.code',
            'Rate to BDT' => 'exchange_rate',
            'Amount Received' => 'amount',
            'Bank Charges' => 'bank_charges',
            'Bank Ref. / Swift No.' => 'bank_ref',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = CommissionReceipt::query()
            ->with(['entryuser:id,name', 'payer', 'account', 'currency'])
            ->latest();

        $this->applySearch($request, $query, ['bank_ref']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Commission Received List')) {
            return $file;
        }

        $data['commissionreceipts'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.realization.commissionreceipts.inc.table', $data)) {
            return $response;
        }

        $data['total'] = CommissionReceipt::count();

        return view('admin.realization.commissionreceipts.view', $data);
    }

    public function create()
    {
        return view('admin.realization.commissionreceipts.create', $this->lookups());
    }

    public function store(CommissionReceiptRequest $request)
    {
        CommissionReceipt::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Commission Received successfully added'];

        return $this->backTo('admin.commissionreceipt.index')->withNotify($notify);
    }

    public function show(CommissionReceipt $commissionreceipt)
    {
        $related = [
            'commission_receipt_allocations' => \App\Models\Realization\CommissionReceiptAllocation::query()->where('commission_receipt_id', $commissionreceipt->id)->latest('id')->get(),
        ];

        return view('admin.realization.commissionreceipts.show', compact('commissionreceipt', 'related'));
    }

    public function edit(CommissionReceipt $commissionreceipt)
    {
        return view('admin.realization.commissionreceipts.edit', array_merge(compact('commissionreceipt'), $this->lookups($commissionreceipt)));
    }

    public function update(CommissionReceiptRequest $request, CommissionReceipt $commissionreceipt)
    {
        $commissionreceipt->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Commission Received successfully updated'];

        return $this->backTo('admin.commissionreceipt.index')->withNotify($notify);
    }

    public function destroy(CommissionReceipt $commissionreceipt)
    {
        try {
            $commissionreceipt->update(['deleted_id' => auth('admin')->id()]);
            $commissionreceipt->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Commission Received is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Commission Received deleted successfully'];

        return $this->backTo('admin.commissionreceipt.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?CommissionReceipt $item = null): array
    {
        return [
            'payerOptions' => DB::table('users')
                ->whereIn('type', ['buyer', 'customer', 'factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->payer_id))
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
