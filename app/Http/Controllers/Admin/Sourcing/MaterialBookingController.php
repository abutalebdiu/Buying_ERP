<?php

namespace App\Http\Controllers\Admin\Sourcing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sourcing\MaterialBookingRequest;
use App\Models\Sourcing\MaterialBooking;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Material Bookings — made by `php artisan erp:make-crud material_bookings --module=Sourcing`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class MaterialBookingController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Booking No.' => 'code',
            'Order' => 'order.id',
            'Supplier' => 'supplier.code',
            'Material' => 'product.code',
            'Qty' => 'qty',
            'Unit' => 'uom.code',
            'Price' => 'price',
            'Currency' => 'currency.code',
            'Exchange Rate' => 'exchange_rate',
            'ETA' => 'eta',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = MaterialBooking::query()
            ->with(['entryuser:id,name', 'order', 'supplier', 'product', 'uom', 'currency'])
            ->latest();

        $this->applySearch($request, $query, ['code']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Material Booking List')) {
            return $file;
        }

        $data['materialbookings'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sourcing.materialbookings.inc.table', $data)) {
            return $response;
        }

        $data['total'] = MaterialBooking::count();

        return view('admin.sourcing.materialbookings.view', $data);
    }

    public function create()
    {
        return view('admin.sourcing.materialbookings.create', $this->lookups());
    }

    public function store(MaterialBookingRequest $request)
    {
        MaterialBooking::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active', 'base_amount' => round((float) $request->input('qty', 0) * (float) $request->input('price', 1) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Material Booking successfully added'];

        return $this->backTo('admin.materialbooking.index')->withNotify($notify);
    }

    public function show(MaterialBooking $materialbooking)
    {
        $related = [];

        return view('admin.sourcing.materialbookings.show', compact('materialbooking', 'related'));
    }

    public function edit(MaterialBooking $materialbooking)
    {
        return view('admin.sourcing.materialbookings.edit', array_merge(compact('materialbooking'), $this->lookups($materialbooking)));
    }

    public function update(MaterialBookingRequest $request, MaterialBooking $materialbooking)
    {
        $materialbooking->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id(), 'base_amount' => round((float) $request->input('qty', 0) * (float) $request->input('price', 1) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Material Booking successfully updated'];

        return $this->backTo('admin.materialbooking.index')->withNotify($notify);
    }

    public function destroy(MaterialBooking $materialbooking)
    {
        try {
            $materialbooking->update(['deleted_id' => auth('admin')->id()]);
            $materialbooking->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Material Booking is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Material Booking deleted successfully'];

        return $this->backTo('admin.materialbooking.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?MaterialBooking $item = null): array
    {
        return [
            'orderOptions' => DB::table('orders')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(oid, concat(\'Order #\', id)), ifnull(concat(\' - \', (select code from users where users.id = orders.customer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'supplierOptions' => DB::table('users')
                ->whereIn('type', ['supplier', 'factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->supplier_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'productOptions' => DB::table('products')
                ->whereNull('deleted_at')
                ->whereIn('item_type', ['fabric', 'trim', 'accessory', 'packing'])
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->product_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'uomOptions' => DB::table('uoms')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->uom_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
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
