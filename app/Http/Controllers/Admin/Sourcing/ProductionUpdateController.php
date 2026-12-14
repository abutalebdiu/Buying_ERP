<?php

namespace App\Http\Controllers\Admin\Sourcing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sourcing\ProductionUpdateRequest;
use App\Models\Sourcing\ProductionUpdate;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Production Updates — made by `php artisan erp:make-crud production_updates --module=Sourcing`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class ProductionUpdateController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Order' => 'order.id',
            'Factory' => 'factory.code',
            'Report Date' => 'report_on',
            'Stage' => 'stage',
            'Colour' => 'color.code',
            'Qty (pcs)' => 'qty',
            'Defects (pcs)' => 'defect_qty',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ProductionUpdate::query()
            ->with(['entryuser:id,name', 'order', 'factory', 'color'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Production Update List')) {
            return $file;
        }

        $data['productionupdates'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sourcing.productionupdates.inc.table', $data)) {
            return $response;
        }

        $data['total'] = ProductionUpdate::count();

        return view('admin.sourcing.productionupdates.view', $data);
    }

    public function create()
    {
        return view('admin.sourcing.productionupdates.create', $this->lookups());
    }

    public function store(ProductionUpdateRequest $request)
    {
        ProductionUpdate::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Production Update successfully added'];

        return $this->backTo('admin.productionupdate.index')->withNotify($notify);
    }

    public function show(ProductionUpdate $productionupdate)
    {
        $related = [];

        return view('admin.sourcing.productionupdates.show', compact('productionupdate', 'related'));
    }

    public function edit(ProductionUpdate $productionupdate)
    {
        return view('admin.sourcing.productionupdates.edit', array_merge(compact('productionupdate'), $this->lookups($productionupdate)));
    }

    public function update(ProductionUpdateRequest $request, ProductionUpdate $productionupdate)
    {
        $productionupdate->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Production Update successfully updated'];

        return $this->backTo('admin.productionupdate.index')->withNotify($notify);
    }

    public function destroy(ProductionUpdate $productionupdate)
    {
        try {
            $productionupdate->update(['deleted_id' => auth('admin')->id()]);
            $productionupdate->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Production Update is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Production Update deleted successfully'];

        return $this->backTo('admin.productionupdate.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?ProductionUpdate $item = null): array
    {
        return [
            'orderOptions' => DB::table('orders')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(oid, concat(\'Order #\', id)), ifnull(concat(\' - \', (select code from users where users.id = orders.customer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'factoryOptions' => DB::table('users')
                ->whereIn('type', ['factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->factory_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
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
