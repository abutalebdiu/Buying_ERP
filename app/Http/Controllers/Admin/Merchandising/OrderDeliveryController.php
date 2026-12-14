<?php

namespace App\Http\Controllers\Admin\Merchandising;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Merchandising\OrderDeliveryRequest;
use App\Models\Merchandising\OrderDelivery;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Order Deliveries — made by `php artisan erp:make-crud order_deliveries --module=Merchandising`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class OrderDeliveryController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Order' => 'order.id',
            'Order Line' => 'orderDetail.id',
            'Delivery No' => 'delivery_no',
            'Ex Factory On' => 'ex_factory_on',
            'ETD' => 'etd',
            'Qty' => 'qty',
            'Ship Mode' => 'ship_mode',
            'Destination Port' => 'destinationPort.code',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = OrderDelivery::query()
            ->with(['entryuser:id,name', 'order', 'orderDetail', 'destinationPort'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Order Delivery List')) {
            return $file;
        }

        $data['orderdeliveries'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.merchandising.orderdeliveries.inc.table', $data)) {
            return $response;
        }

        $data['total'] = OrderDelivery::count();

        return view('admin.merchandising.orderdeliveries.view', $data);
    }

    public function create()
    {
        return view('admin.merchandising.orderdeliveries.create', $this->lookups());
    }

    public function store(OrderDeliveryRequest $request)
    {
        OrderDelivery::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Order Delivery successfully added'];

        return $this->backTo('admin.orderdelivery.index')->withNotify($notify);
    }

    public function show(OrderDelivery $orderdelivery)
    {
        $related = [];

        return view('admin.merchandising.orderdeliveries.show', compact('orderdelivery', 'related'));
    }

    public function edit(OrderDelivery $orderdelivery)
    {
        return view('admin.merchandising.orderdeliveries.edit', array_merge(compact('orderdelivery'), $this->lookups($orderdelivery)));
    }

    public function update(OrderDeliveryRequest $request, OrderDelivery $orderdelivery)
    {
        $orderdelivery->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Order Delivery successfully updated'];

        return $this->backTo('admin.orderdelivery.index')->withNotify($notify);
    }

    public function destroy(OrderDelivery $orderdelivery)
    {
        try {
            $orderdelivery->update(['deleted_id' => auth('admin')->id()]);
            $orderdelivery->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Order Delivery is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Order Delivery deleted successfully'];

        return $this->backTo('admin.orderdelivery.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?OrderDelivery $item = null): array
    {
        return [
            'orderOptions' => DB::table('orders')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(oid, concat(\'Order #\', id)), ifnull(concat(\' - \', (select code from users where users.id = orders.customer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'orderDetailOptions' => DB::table('order_details')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_detail_id))
                ->orderBy('id')->get(['id', DB::raw('(concat((select ifnull(oid, concat(\'Order #\', orders.id)) from orders where orders.id = order_details.order_id), \' - \', ifnull((select style_no from styles where styles.id = order_details.style_id), (select name from products where products.id = order_details.product_id)))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'destinationPortOptions' => DB::table('ports')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->destination_port_id))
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
