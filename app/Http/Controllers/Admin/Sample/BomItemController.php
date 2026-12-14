<?php

namespace App\Http\Controllers\Admin\Sample;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sample\BomItemRequest;
use App\Models\Sample\BomItem;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * BOM Items — made by `php artisan erp:make-crud bom_items --module=Sample`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class BomItemController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'BOM' => 'bom.version',
            'Product' => 'product.code',
            'Color' => 'color.code',
            'Consumption' => 'consumption',
            'UOM' => 'uom.code',
            'Wastage %' => 'wastage_pct',
            'Placement' => 'placement',
            'Supplier' => 'supplier.code',
        ];
    }

    public function index(Request $request)
    {
        $query = BomItem::query()
            ->with(['bom', 'product', 'color', 'uom', 'supplier'])
            ->latest();

        $this->applySearch($request, $query, ['placement']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'BOM Item List')) {
            return $file;
        }

        $data['bomitems'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sample.bomitems.inc.table', $data)) {
            return $response;
        }

        $data['total'] = BomItem::count();

        return view('admin.sample.bomitems.view', $data);
    }

    public function create()
    {
        return view('admin.sample.bomitems.create', $this->lookups());
    }

    public function store(BomItemRequest $request)
    {
        BomItem::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'BOM Item successfully added'];

        return $this->backTo('admin.bomitem.index')->withNotify($notify);
    }

    public function show(BomItem $bomitem)
    {
        $related = [];

        return view('admin.sample.bomitems.show', compact('bomitem', 'related'));
    }

    public function edit(BomItem $bomitem)
    {
        return view('admin.sample.bomitems.edit', array_merge(compact('bomitem'), $this->lookups($bomitem)));
    }

    public function update(BomItemRequest $request, BomItem $bomitem)
    {
        $bomitem->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'BOM Item successfully updated'];

        return $this->backTo('admin.bomitem.index')->withNotify($notify);
    }

    public function destroy(BomItem $bomitem)
    {
        try {
            $bomitem->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This BOM Item is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'BOM Item deleted successfully'];

        return $this->backTo('admin.bomitem.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?BomItem $item = null): array
    {
        return [
            'bomOptions' => DB::table('boms')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->bom_id))
                ->orderBy('id')->get(['id', DB::raw('(concat((select style_no from styles where styles.id = boms.style_id), \' - BOM v\', ifnull(version, \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'productOptions' => DB::table('products')
                ->whereNull('deleted_at')
                ->whereIn('item_type', ['fabric', 'trim', 'accessory', 'packing'])
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->product_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'colorOptions' => DB::table('colors')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->color_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'uomOptions' => DB::table('uoms')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->uom_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'supplierOptions' => DB::table('users')
                ->whereIn('type', ['supplier', 'factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->supplier_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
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
