<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Inventory\ReservationRequest;
use App\Models\Inventory\Reservation;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Reservations — made by `php artisan erp:make-crud reservations --module=Inventory`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class ReservationController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Product' => 'product.code',
            'Warehouse' => 'warehouse.code',
            'For Order' => 'order.id',
            'Qty' => 'qty',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Reservation::query()
            ->with(['entryuser:id,name', 'product', 'warehouse', 'order'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Reservation List')) {
            return $file;
        }

        $data['reservations'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.inventory.reservations.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Reservation::count();

        return view('admin.inventory.reservations.view', $data);
    }

    public function create()
    {
        return view('admin.inventory.reservations.create', $this->lookups());
    }

    public function store(ReservationRequest $request)
    {
        Reservation::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Reservation successfully added'];

        return $this->backTo('admin.reservation.index')->withNotify($notify);
    }

    public function show(Reservation $reservation)
    {
        $related = [];

        return view('admin.inventory.reservations.show', compact('reservation', 'related'));
    }

    public function edit(Reservation $reservation)
    {
        return view('admin.inventory.reservations.edit', array_merge(compact('reservation'), $this->lookups($reservation)));
    }

    public function update(ReservationRequest $request, Reservation $reservation)
    {
        $reservation->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Reservation successfully updated'];

        return $this->backTo('admin.reservation.index')->withNotify($notify);
    }

    public function destroy(Reservation $reservation)
    {
        try {
            $reservation->update(['deleted_id' => auth('admin')->id()]);
            $reservation->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Reservation is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Reservation deleted successfully'];

        return $this->backTo('admin.reservation.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Reservation $item = null): array
    {
        return [
            'productOptions' => DB::table('products')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->product_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'warehouseOptions' => DB::table('warehouses')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->warehouse_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'orderOptions' => DB::table('orders')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(oid, concat(\'Order #\', id)), ifnull(concat(\' - \', (select code from users where users.id = orders.customer_id)), \'\'))) as label')])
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
