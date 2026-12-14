<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Inventory\LotRequest;
use App\Models\Inventory\Lot;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Lots — made by `php artisan erp:make-crud lots --module=Inventory`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class LotController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Product' => 'product.code',
            'Lot No.' => 'code',
            'Received On' => 'received_on',
            'Expires On' => 'expires_on',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Lot::query()
            ->with(['entryuser:id,name', 'product'])
            ->latest();

        $this->applySearch($request, $query, ['code']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Lot List')) {
            return $file;
        }

        $data['lots'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.inventory.lots.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Lot::count();

        return view('admin.inventory.lots.view', $data);
    }

    public function create()
    {
        return view('admin.inventory.lots.create', $this->lookups());
    }

    public function store(LotRequest $request)
    {
        Lot::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Lot successfully added'];

        return $this->backTo('admin.lot.index')->withNotify($notify);
    }

    public function show(Lot $lot)
    {
        $related = [];

        return view('admin.inventory.lots.show', compact('lot', 'related'));
    }

    public function edit(Lot $lot)
    {
        return view('admin.inventory.lots.edit', array_merge(compact('lot'), $this->lookups($lot)));
    }

    public function update(LotRequest $request, Lot $lot)
    {
        $lot->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Lot successfully updated'];

        return $this->backTo('admin.lot.index')->withNotify($notify);
    }

    public function destroy(Lot $lot)
    {
        try {
            $lot->update(['deleted_id' => auth('admin')->id()]);
            $lot->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Lot is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Lot deleted successfully'];

        return $this->backTo('admin.lot.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Lot $item = null): array
    {
        return [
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
