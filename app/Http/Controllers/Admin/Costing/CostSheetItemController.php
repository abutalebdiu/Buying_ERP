<?php

namespace App\Http\Controllers\Admin\Costing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Costing\CostSheetItemRequest;
use App\Models\Costing\CostSheetItem;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Cost Sheet Items — made by `php artisan erp:make-crud cost_sheet_items --module=Costing`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CostSheetItemController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Cost Sheet' => 'costSheet.code',
            'Cost Head' => 'costHead.code',
            'Product' => 'product.code',
            'Consumption' => 'consumption',
            'Unit Price' => 'unit_price',
        ];
    }

    public function index(Request $request)
    {
        $query = CostSheetItem::query()
            ->with(['costSheet', 'costHead', 'product'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Cost Sheet Item List')) {
            return $file;
        }

        $data['costsheetitems'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.costing.costsheetitems.inc.table', $data)) {
            return $response;
        }

        $data['total'] = CostSheetItem::count();

        return view('admin.costing.costsheetitems.view', $data);
    }

    public function create()
    {
        return view('admin.costing.costsheetitems.create', $this->lookups());
    }

    public function store(CostSheetItemRequest $request)
    {
        CostSheetItem::create(array_merge($request->validated(), ['amount' => round((float) $request->input('consumption', 0) * (float) $request->input('unit_price', 1), 4)]));

        $notify[] = ['success', 'Cost Sheet Item successfully added'];

        return $this->backTo('admin.costsheetitem.index')->withNotify($notify);
    }

    public function show(CostSheetItem $costsheetitem)
    {
        $related = [];

        return view('admin.costing.costsheetitems.show', compact('costsheetitem', 'related'));
    }

    public function edit(CostSheetItem $costsheetitem)
    {
        return view('admin.costing.costsheetitems.edit', array_merge(compact('costsheetitem'), $this->lookups($costsheetitem)));
    }

    public function update(CostSheetItemRequest $request, CostSheetItem $costsheetitem)
    {
        $costsheetitem->update(array_merge($request->validated(), ['amount' => round((float) $request->input('consumption', 0) * (float) $request->input('unit_price', 1), 4)]));

        $notify[] = ['success', 'Cost Sheet Item successfully updated'];

        return $this->backTo('admin.costsheetitem.index')->withNotify($notify);
    }

    public function destroy(CostSheetItem $costsheetitem)
    {
        try {
            $costsheetitem->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Cost Sheet Item is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Cost Sheet Item deleted successfully'];

        return $this->backTo('admin.costsheetitem.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?CostSheetItem $item = null): array
    {
        return [
            'costSheetOptions' => DB::table('cost_sheets')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->cost_sheet_id))
                ->orderBy('code')->get(['id', 'code'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->code]),
            'costHeadOptions' => DB::table('cost_heads')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->cost_head_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'productOptions' => DB::table('products')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->product_id))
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
