<?php

namespace App\Http\Controllers\Admin\Commercial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Commercial\ShipmentLineRequest;
use App\Models\Commercial\ShipmentLine;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Shipment Lines — made by `php artisan erp:make-crud shipment_lines --module=Commercial`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class ShipmentLineController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Shipment' => 'shipment.code',
            'Order Line' => 'orderDetail.id',
            'Delivery' => 'orderDelivery.id',
            'Qty (pcs)' => 'qty',
            'Cartons' => 'cartons',
        ];
    }

    public function index(Request $request)
    {
        $query = ShipmentLine::query()
            ->with(['shipment', 'orderDetail', 'orderDelivery'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Shipment Line List')) {
            return $file;
        }

        $data['shipmentlines'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.commercial.shipmentlines.inc.table', $data)) {
            return $response;
        }

        $data['total'] = ShipmentLine::count();

        return view('admin.commercial.shipmentlines.view', $data);
    }

    public function create()
    {
        return view('admin.commercial.shipmentlines.create', $this->lookups());
    }

    public function store(ShipmentLineRequest $request)
    {
        ShipmentLine::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Shipment Line successfully added'];

        return $this->backTo('admin.shipmentline.index')->withNotify($notify);
    }

    public function show(ShipmentLine $shipmentline)
    {
        $related = [];

        return view('admin.commercial.shipmentlines.show', compact('shipmentline', 'related'));
    }

    public function edit(ShipmentLine $shipmentline)
    {
        return view('admin.commercial.shipmentlines.edit', array_merge(compact('shipmentline'), $this->lookups($shipmentline)));
    }

    public function update(ShipmentLineRequest $request, ShipmentLine $shipmentline)
    {
        $shipmentline->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Shipment Line successfully updated'];

        return $this->backTo('admin.shipmentline.index')->withNotify($notify);
    }

    public function destroy(ShipmentLine $shipmentline)
    {
        try {
            $shipmentline->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Shipment Line is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Shipment Line deleted successfully'];

        return $this->backTo('admin.shipmentline.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?ShipmentLine $item = null): array
    {
        return [
            'shipmentOptions' => DB::table('shipments')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->shipment_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = shipments.buyer_id)), \'\'), ifnull(concat(\' (\', bl_no, \')\'), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'orderDetailOptions' => DB::table('order_details')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_detail_id))
                ->orderBy('id')->get(['id', DB::raw('(concat((select ifnull(oid, concat(\'Order #\', orders.id)) from orders where orders.id = order_details.order_id), \' - \', ifnull((select style_no from styles where styles.id = order_details.style_id), (select name from products where products.id = order_details.product_id)))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'orderDeliveryOptions' => DB::table('order_deliveries')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_delivery_id))
                ->orderBy('id')->get(['id', DB::raw('(concat((select ifnull(oid, concat(\'Order #\', orders.id)) from orders where orders.id = order_deliveries.order_id), \' - Delivery \', delivery_no, \' (\', trim(trailing \'.\' from trim(trailing \'0\' from qty)), \' pcs)\')) as label')])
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
