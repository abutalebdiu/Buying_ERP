<?php

namespace App\Http\Controllers\Admin\Quality;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Quality\InspectionRequest;
use App\Models\Quality\Inspection;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Inspections — made by `php artisan erp:make-crud inspections --module=Quality`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class InspectionController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Order' => 'order.id',
            'Delivery' => 'orderDelivery.id',
            'Factory' => 'factory.code',
            'Type' => 'type',
            'Inspected On' => 'inspected_on',
            'Inspector' => 'inspector.emp_id',
            'Third-party Inspector' => 'thirdParty.code',
            'AQL Plan' => 'aqlPlan.name',
            'Lot Qty (pcs)' => 'lot_qty',
            'Inspector Summary' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Inspection::query()
            ->with(['entryuser:id,name', 'order', 'orderDelivery', 'factory', 'inspector', 'thirdParty', 'aqlPlan'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Inspection List')) {
            return $file;
        }

        $data['inspections'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.quality.inspections.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Inspection::count();

        return view('admin.quality.inspections.view', $data);
    }

    public function create()
    {
        return view('admin.quality.inspections.create', $this->lookups());
    }

    public function store(InspectionRequest $request)
    {
        Inspection::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Inspection successfully added'];

        return $this->backTo('admin.inspection.index')->withNotify($notify);
    }

    public function show(Inspection $inspection)
    {
        $related = [
            'inspection_defects' => \App\Models\Quality\InspectionDefect::query()->where('inspection_id', $inspection->id)->latest('id')->get(),
            'capas' => \App\Models\Quality\Capa::query()->where('inspection_id', $inspection->id)->latest('id')->get(),
        ];

        return view('admin.quality.inspections.show', compact('inspection', 'related'));
    }

    public function edit(Inspection $inspection)
    {
        return view('admin.quality.inspections.edit', array_merge(compact('inspection'), $this->lookups($inspection)));
    }

    public function update(InspectionRequest $request, Inspection $inspection)
    {
        $inspection->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Inspection successfully updated'];

        return $this->backTo('admin.inspection.index')->withNotify($notify);
    }

    public function destroy(Inspection $inspection)
    {
        try {
            $inspection->update(['deleted_id' => auth('admin')->id()]);
            $inspection->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Inspection is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Inspection deleted successfully'];

        return $this->backTo('admin.inspection.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Inspection $item = null): array
    {
        return [
            'orderOptions' => DB::table('orders')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(oid, concat(\'Order #\', id)), ifnull(concat(\' - \', (select code from users where users.id = orders.customer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'orderDeliveryOptions' => DB::table('order_deliveries')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_delivery_id))
                ->orderBy('id')->get(['id', DB::raw('(concat((select ifnull(oid, concat(\'Order #\', orders.id)) from orders where orders.id = order_deliveries.order_id), \' - Delivery \', delivery_no, \' (\', trim(trailing \'.\' from trim(trailing \'0\' from qty)), \' pcs)\')) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'factoryOptions' => DB::table('users')
                ->whereIn('type', ['factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->factory_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'inspectorOptions' => DB::table('employees')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->inspector_id))
                ->orderBy('emp_id')->get(['id', 'emp_id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->emp_id, $r->name])->filter()->implode(' - ')]),
            'thirdPartyOptions' => DB::table('users')
                ->whereIn('type', ['inspection', 'lab'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->third_party_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'aqlPlanOptions' => DB::table('aql_plans')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->aql_plan_id))
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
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
