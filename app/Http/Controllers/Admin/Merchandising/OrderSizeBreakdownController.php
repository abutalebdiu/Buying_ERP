<?php

namespace App\Http\Controllers\Admin\Merchandising;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Merchandising\OrderSizeBreakdownRequest;
use App\Models\Merchandising\OrderSizeBreakdown;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Order Size Breakdowns — made by `php artisan erp:make-crud order_size_breakdowns --module=Merchandising`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class OrderSizeBreakdownController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Order Line' => 'orderDetail.id',
            'Color' => 'color.code',
            'Size' => 'size.code',
            'Qty' => 'qty',
            'Price' => 'price',
        ];
    }

    public function index(Request $request)
    {
        $query = OrderSizeBreakdown::query()
            ->with(['orderDetail', 'color', 'size'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Order Size Breakdown List')) {
            return $file;
        }

        $data['ordersizebreakdowns'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.merchandising.ordersizebreakdowns.inc.table', $data)) {
            return $response;
        }

        $data['total'] = OrderSizeBreakdown::count();

        return view('admin.merchandising.ordersizebreakdowns.view', $data);
    }

    public function create()
    {
        return view('admin.merchandising.ordersizebreakdowns.create', $this->lookups());
    }

    public function store(OrderSizeBreakdownRequest $request)
    {
        OrderSizeBreakdown::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Order Size Breakdown successfully added'];

        return $this->backTo('admin.ordersizebreakdown.index')->withNotify($notify);
    }

    public function show(OrderSizeBreakdown $ordersizebreakdown)
    {
        $related = [];

        return view('admin.merchandising.ordersizebreakdowns.show', compact('ordersizebreakdown', 'related'));
    }

    public function edit(OrderSizeBreakdown $ordersizebreakdown)
    {
        return view('admin.merchandising.ordersizebreakdowns.edit', array_merge(compact('ordersizebreakdown'), $this->lookups($ordersizebreakdown)));
    }

    public function update(OrderSizeBreakdownRequest $request, OrderSizeBreakdown $ordersizebreakdown)
    {
        $ordersizebreakdown->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Order Size Breakdown successfully updated'];

        return $this->backTo('admin.ordersizebreakdown.index')->withNotify($notify);
    }

    public function destroy(OrderSizeBreakdown $ordersizebreakdown)
    {
        try {
            $ordersizebreakdown->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Order Size Breakdown is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Order Size Breakdown deleted successfully'];

        return $this->backTo('admin.ordersizebreakdown.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?OrderSizeBreakdown $item = null): array
    {
        return [
            'orderDetailOptions' => DB::table('order_details')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_detail_id))
                ->orderBy('id')->get(['id', DB::raw('(concat((select ifnull(oid, concat(\'Order #\', orders.id)) from orders where orders.id = order_details.order_id), \' - \', ifnull((select style_no from styles where styles.id = order_details.style_id), (select name from products where products.id = order_details.product_id)))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'colorOptions' => DB::table('colors')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->color_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'sizeOptions' => DB::table('sizes')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->size_id))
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
