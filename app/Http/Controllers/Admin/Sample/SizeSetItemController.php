<?php

namespace App\Http\Controllers\Admin\Sample;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sample\SizeSetItemRequest;
use App\Models\Sample\SizeSetItem;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Size Set Items — made by `php artisan erp:make-crud size_set_items --module=Sample`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class SizeSetItemController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Size Set' => 'sizeSet.name',
            'Size' => 'size.code',
            'Sort' => 'sort',
        ];
    }

    public function index(Request $request)
    {
        $query = SizeSetItem::query()
            ->with(['sizeSet', 'size'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Size Set Item List')) {
            return $file;
        }

        $data['sizesetitems'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sample.sizesetitems.inc.table', $data)) {
            return $response;
        }

        $data['total'] = SizeSetItem::count();

        return view('admin.sample.sizesetitems.view', $data);
    }

    public function create()
    {
        return view('admin.sample.sizesetitems.create', $this->lookups());
    }

    public function store(SizeSetItemRequest $request)
    {
        SizeSetItem::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Size Set Item successfully added'];

        return $this->backTo('admin.sizesetitem.index')->withNotify($notify);
    }

    public function show(SizeSetItem $sizesetitem)
    {
        $related = [];

        return view('admin.sample.sizesetitems.show', compact('sizesetitem', 'related'));
    }

    public function edit(SizeSetItem $sizesetitem)
    {
        return view('admin.sample.sizesetitems.edit', array_merge(compact('sizesetitem'), $this->lookups($sizesetitem)));
    }

    public function update(SizeSetItemRequest $request, SizeSetItem $sizesetitem)
    {
        $sizesetitem->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Size Set Item successfully updated'];

        return $this->backTo('admin.sizesetitem.index')->withNotify($notify);
    }

    public function destroy(SizeSetItem $sizesetitem)
    {
        try {
            $sizesetitem->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Size Set Item is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Size Set Item deleted successfully'];

        return $this->backTo('admin.sizesetitem.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?SizeSetItem $item = null): array
    {
        return [
            'sizeSetOptions' => DB::table('size_sets')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->size_set_id))
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
            'sizeOptions' => DB::table('sizes')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->size_id))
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
