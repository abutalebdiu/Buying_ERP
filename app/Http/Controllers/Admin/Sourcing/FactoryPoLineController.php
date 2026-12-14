<?php

namespace App\Http\Controllers\Admin\Sourcing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sourcing\FactoryPoLineRequest;
use App\Models\Sourcing\FactoryPoLine;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Factory PO Lines — made by `php artisan erp:make-crud factory_po_lines --module=Sourcing`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class FactoryPoLineController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Factory PO' => 'factoryPo.code',
            'Order Line' => 'orderDetail.id',
            'Qty' => 'qty',
            'Price / pc' => 'price',
        ];
    }

    public function index(Request $request)
    {
        $query = FactoryPoLine::query()
            ->with(['factoryPo', 'orderDetail'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Factory PO Line List')) {
            return $file;
        }

        $data['factorypolines'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sourcing.factorypolines.inc.table', $data)) {
            return $response;
        }

        $data['total'] = FactoryPoLine::count();

        return view('admin.sourcing.factorypolines.view', $data);
    }

    public function create()
    {
        return view('admin.sourcing.factorypolines.create', $this->lookups());
    }

    public function store(FactoryPoLineRequest $request)
    {
        FactoryPoLine::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Factory PO Line successfully added'];

        return $this->backTo('admin.factorypoline.index')->withNotify($notify);
    }

    public function show(FactoryPoLine $factorypoline)
    {
        $related = [];

        return view('admin.sourcing.factorypolines.show', compact('factorypoline', 'related'));
    }

    public function edit(FactoryPoLine $factorypoline)
    {
        return view('admin.sourcing.factorypolines.edit', array_merge(compact('factorypoline'), $this->lookups($factorypoline)));
    }

    public function update(FactoryPoLineRequest $request, FactoryPoLine $factorypoline)
    {
        $factorypoline->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Factory PO Line successfully updated'];

        return $this->backTo('admin.factorypoline.index')->withNotify($notify);
    }

    public function destroy(FactoryPoLine $factorypoline)
    {
        try {
            $factorypoline->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Factory PO Line is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Factory PO Line deleted successfully'];

        return $this->backTo('admin.factorypoline.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?FactoryPoLine $item = null): array
    {
        return [
            'factoryPoOptions' => DB::table('factory_pos')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->factory_po_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = factory_pos.factory_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'orderDetailOptions' => DB::table('order_details')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_detail_id))
                ->orderBy('id')->get(['id', DB::raw('(concat((select ifnull(oid, concat(\'Order #\', orders.id)) from orders where orders.id = order_details.order_id), \' - \', ifnull((select style_no from styles where styles.id = order_details.style_id), (select name from products where products.id = order_details.product_id)))) as label')])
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
