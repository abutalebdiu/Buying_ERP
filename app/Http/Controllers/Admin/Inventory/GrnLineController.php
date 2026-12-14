<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Inventory\GrnLineRequest;
use App\Models\Inventory\GrnLine;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * GRN Lines — made by `php artisan erp:make-crud grn_lines --module=Inventory`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class GrnLineController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'GRN' => 'grn.code',
            'Product' => 'product.code',
            'Colour' => 'color.code',
            'Purchase Line' => 'purchaseDetail.id',
            'Lot' => 'lot.code',
            'Bin' => 'bin.code',
            'Qty' => 'qty',
            'Unit' => 'uom.code',
            'Unit Cost (BDT)' => 'unit_cost',
        ];
    }

    public function index(Request $request)
    {
        $query = GrnLine::query()
            ->with(['grn', 'product', 'color', 'purchaseDetail', 'lot', 'bin', 'uom'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'GRN Line List')) {
            return $file;
        }

        $data['grnlines'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.inventory.grnlines.inc.table', $data)) {
            return $response;
        }

        $data['total'] = GrnLine::count();

        return view('admin.inventory.grnlines.view', $data);
    }

    public function create()
    {
        return view('admin.inventory.grnlines.create', $this->lookups());
    }

    public function store(GrnLineRequest $request)
    {
        GrnLine::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'GRN Line successfully added'];

        return $this->backTo('admin.grnline.index')->withNotify($notify);
    }

    public function show(GrnLine $grnline)
    {
        $related = [];

        return view('admin.inventory.grnlines.show', compact('grnline', 'related'));
    }

    public function edit(GrnLine $grnline)
    {
        return view('admin.inventory.grnlines.edit', array_merge(compact('grnline'), $this->lookups($grnline)));
    }

    public function update(GrnLineRequest $request, GrnLine $grnline)
    {
        $grnline->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'GRN Line successfully updated'];

        return $this->backTo('admin.grnline.index')->withNotify($notify);
    }

    public function destroy(GrnLine $grnline)
    {
        try {
            $grnline->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This GRN Line is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'GRN Line deleted successfully'];

        return $this->backTo('admin.grnline.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?GrnLine $item = null): array
    {
        return [
            'grnOptions' => DB::table('grns')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->grn_id))
                ->orderBy('code')->get(['id', 'code'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->code]),
            'productOptions' => DB::table('products')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->product_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'colorOptions' => DB::table('colors')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->color_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'purchaseDetailOptions' => DB::table('purchase_details')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->purchase_detail_id))
                ->orderBy('id')->get(['id', DB::raw('(concat((select ifnull(pid, concat(\'Purchase #\', purchses.id)) from purchses where purchses.id = purchase_details.purchase_id), \' - \', ifnull((select name from products where products.id = purchase_details.product_id), \'\'), \' (\', trim(trailing \'.\' from trim(trailing \'0\' from qty)), \')\')) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'lotOptions' => DB::table('lots')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->lot_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull((select ifnull(code, name) from products where products.id = lots.product_id), \'\'), \' / \', code)) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'binOptions' => DB::table('bins')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->bin_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull((select ifnull(code, name) from warehouses where warehouses.id = bins.warehouse_id), \'\'), \' / \', code, ifnull(concat(\' - \', name), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'uomOptions' => DB::table('uoms')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->uom_id))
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
