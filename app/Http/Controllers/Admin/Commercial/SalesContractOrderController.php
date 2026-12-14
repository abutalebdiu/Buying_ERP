<?php

namespace App\Http\Controllers\Admin\Commercial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Commercial\SalesContractOrderRequest;
use App\Models\Commercial\SalesContractOrder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Sales Contract Orders — made by `php artisan erp:make-crud sales_contract_orders --module=Commercial`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class SalesContractOrderController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Sales Contract' => 'salesContract.code',
            'Order' => 'order.id',
            'Value on Contract' => 'value',
        ];
    }

    public function index(Request $request)
    {
        $query = SalesContractOrder::query()
            ->with(['salesContract', 'order'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Sales Contract Order List')) {
            return $file;
        }

        $data['salescontractorders'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.commercial.salescontractorders.inc.table', $data)) {
            return $response;
        }

        $data['total'] = SalesContractOrder::count();

        return view('admin.commercial.salescontractorders.view', $data);
    }

    public function create()
    {
        return view('admin.commercial.salescontractorders.create', $this->lookups());
    }

    public function store(SalesContractOrderRequest $request)
    {
        SalesContractOrder::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Sales Contract Order successfully added'];

        return $this->backTo('admin.salescontractorder.index')->withNotify($notify);
    }

    public function show(SalesContractOrder $salescontractorder)
    {
        $related = [];

        return view('admin.commercial.salescontractorders.show', compact('salescontractorder', 'related'));
    }

    public function edit(SalesContractOrder $salescontractorder)
    {
        return view('admin.commercial.salescontractorders.edit', array_merge(compact('salescontractorder'), $this->lookups($salescontractorder)));
    }

    public function update(SalesContractOrderRequest $request, SalesContractOrder $salescontractorder)
    {
        $salescontractorder->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Sales Contract Order successfully updated'];

        return $this->backTo('admin.salescontractorder.index')->withNotify($notify);
    }

    public function destroy(SalesContractOrder $salescontractorder)
    {
        try {
            $salescontractorder->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Sales Contract Order is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Sales Contract Order deleted successfully'];

        return $this->backTo('admin.salescontractorder.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?SalesContractOrder $item = null): array
    {
        return [
            'salesContractOptions' => DB::table('sales_contracts')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->sales_contract_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = sales_contracts.buyer_id)), \'\'))) as label')])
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
