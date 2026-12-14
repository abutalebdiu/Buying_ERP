<?php

namespace App\Http\Controllers\Admin\Commercial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Commercial\CartonRequest;
use App\Models\Commercial\Carton;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Cartons — made by `php artisan erp:make-crud cartons --module=Commercial`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CartonController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Packing List' => 'packingList.code',
            'Carton From' => 'carton_from',
            'Carton To' => 'carton_to',
            'Order Line' => 'orderDetail.id',
            'Colour' => 'color.code',
            'Size Ratio' => 'size_ratio',
            'Pcs / Carton' => 'pcs_per_carton',
            'Net kg / Carton' => 'net_kg',
            'Gross kg / Carton' => 'gross_kg',
            'Carton Size (L x W x H cm)' => 'dims',
        ];
    }

    public function index(Request $request)
    {
        $query = Carton::query()
            ->with(['packingList', 'orderDetail', 'color'])
            ->latest();

        $this->applySearch($request, $query, ['dims']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Carton List')) {
            return $file;
        }

        $data['cartons'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.commercial.cartons.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Carton::count();

        return view('admin.commercial.cartons.view', $data);
    }

    public function create()
    {
        return view('admin.commercial.cartons.create', $this->lookups());
    }

    public function store(CartonRequest $request)
    {
        Carton::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Carton successfully added'];

        return $this->backTo('admin.carton.index')->withNotify($notify);
    }

    public function show(Carton $carton)
    {
        $related = [];

        return view('admin.commercial.cartons.show', compact('carton', 'related'));
    }

    public function edit(Carton $carton)
    {
        return view('admin.commercial.cartons.edit', array_merge(compact('carton'), $this->lookups($carton)));
    }

    public function update(CartonRequest $request, Carton $carton)
    {
        $carton->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Carton successfully updated'];

        return $this->backTo('admin.carton.index')->withNotify($notify);
    }

    public function destroy(Carton $carton)
    {
        try {
            $carton->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Carton is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Carton deleted successfully'];

        return $this->backTo('admin.carton.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Carton $item = null): array
    {
        return [
            'packingListOptions' => DB::table('packing_lists')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->packing_list_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from shipments where shipments.id = packing_lists.shipment_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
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
