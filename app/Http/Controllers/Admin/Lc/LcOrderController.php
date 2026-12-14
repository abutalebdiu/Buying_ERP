<?php

namespace App\Http\Controllers\Admin\Lc;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Lc\LcOrderRequest;
use App\Models\Lc\LcOrder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Orders on LC — made by `php artisan erp:make-crud lc_orders --module=Lc`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class LcOrderController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'LC' => 'lc.lc_no',
            'Order' => 'order.id',
            'Value on LC' => 'value',
        ];
    }

    public function index(Request $request)
    {
        $query = LcOrder::query()
            ->with(['lc', 'order'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Order on LC List')) {
            return $file;
        }

        $data['lcorders'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.lc.lcorders.inc.table', $data)) {
            return $response;
        }

        $data['total'] = LcOrder::count();

        return view('admin.lc.lcorders.view', $data);
    }

    public function create()
    {
        return view('admin.lc.lcorders.create', $this->lookups());
    }

    public function store(LcOrderRequest $request)
    {
        LcOrder::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Order on LC successfully added'];

        return $this->backTo('admin.lcorder.index')->withNotify($notify);
    }

    public function show(LcOrder $lcorder)
    {
        $related = [];

        return view('admin.lc.lcorders.show', compact('lcorder', 'related'));
    }

    public function edit(LcOrder $lcorder)
    {
        return view('admin.lc.lcorders.edit', array_merge(compact('lcorder'), $this->lookups($lcorder)));
    }

    public function update(LcOrderRequest $request, LcOrder $lcorder)
    {
        $lcorder->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Order on LC successfully updated'];

        return $this->backTo('admin.lcorder.index')->withNotify($notify);
    }

    public function destroy(LcOrder $lcorder)
    {
        try {
            $lcorder->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Order on LC is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Order on LC deleted successfully'];

        return $this->backTo('admin.lcorder.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?LcOrder $item = null): array
    {
        return [
            'lcOptions' => DB::table('lcs')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->lc_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(lc_no, ifnull(concat(\' - \', (select code from users where users.id = lcs.buyer_id)), \'\'), if(is_own = 1, \'\', \' (factory)\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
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
