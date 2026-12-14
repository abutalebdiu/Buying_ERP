<?php

namespace App\Http\Controllers\Admin\Logistics;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Logistics\FreightBillRequest;
use App\Models\Logistics\FreightBill;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Freight Bills — made by `php artisan erp:make-crud freight_bills --module=Logistics`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class FreightBillController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Shipment' => 'shipment.code',
            'Billed By' => 'vendor.code',
            'Charge' => 'costHead.code',
            'Bill No.' => 'bill_no',
            'Bill Date' => 'bill_on',
            'Due On' => 'due_on',
            'Bill Amount' => 'amount',
            'Currency' => 'currency.code',
            'Exchange Rate' => 'exchange_rate',
            'Paid' => 'paid_amount',
            'Paid On' => 'paid_on',
            'Paid From Account' => 'account.title',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = FreightBill::query()
            ->with(['entryuser:id,name', 'shipment', 'vendor', 'costHead', 'currency', 'account'])
            ->latest();

        $this->applySearch($request, $query, ['bill_no']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Freight Bill List')) {
            return $file;
        }

        $data['freightbills'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.logistics.freightbills.inc.table', $data)) {
            return $response;
        }

        $data['total'] = FreightBill::count();

        return view('admin.logistics.freightbills.view', $data);
    }

    public function create()
    {
        return view('admin.logistics.freightbills.create', $this->lookups());
    }

    public function store(FreightBillRequest $request)
    {
        FreightBill::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active', 'base_amount' => round((float) $request->input('amount', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Freight Bill successfully added'];

        return $this->backTo('admin.freightbill.index')->withNotify($notify);
    }

    public function show(FreightBill $freightbill)
    {
        $related = [];

        return view('admin.logistics.freightbills.show', compact('freightbill', 'related'));
    }

    public function edit(FreightBill $freightbill)
    {
        return view('admin.logistics.freightbills.edit', array_merge(compact('freightbill'), $this->lookups($freightbill)));
    }

    public function update(FreightBillRequest $request, FreightBill $freightbill)
    {
        $freightbill->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id(), 'base_amount' => round((float) $request->input('amount', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Freight Bill successfully updated'];

        return $this->backTo('admin.freightbill.index')->withNotify($notify);
    }

    public function destroy(FreightBill $freightbill)
    {
        try {
            $freightbill->update(['deleted_id' => auth('admin')->id()]);
            $freightbill->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Freight Bill is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Freight Bill deleted successfully'];

        return $this->backTo('admin.freightbill.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?FreightBill $item = null): array
    {
        return [
            'shipmentOptions' => DB::table('shipments')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->shipment_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = shipments.buyer_id)), \'\'), ifnull(concat(\' (\', bl_no, \')\'), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'vendorOptions' => DB::table('users')
                ->whereIn('type', ['forwarder', 'cnf', 'transport'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->vendor_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'costHeadOptions' => DB::table('cost_heads')
                ->whereNull('deleted_at')
                ->whereIn('group', ['freight', 'other'])
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->cost_head_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'currencyOptions' => DB::table('currencies')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->currency_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'accountOptions' => DB::table('accounts')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->account_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(bank_name, title), ifnull(concat(\' - \', account_number), \'\'))) as label')])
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
