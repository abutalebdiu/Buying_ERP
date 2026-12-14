<?php

namespace App\Http\Controllers\Admin\Sample;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sample\SizeRequest;
use App\Models\Sample\Size;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Sizes — made by `php artisan erp:make-crud sizes --module=Sample`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class SizeController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Name' => 'name',
            'Sort' => 'sort',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Size::query()
            ->with(['entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Size List')) {
            return $file;
        }

        $data['sizes'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sample.sizes.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Size::count();

        return view('admin.sample.sizes.view', $data);
    }

    public function create()
    {
        return view('admin.sample.sizes.create', $this->lookups());
    }

    public function store(SizeRequest $request)
    {
        Size::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Size successfully added'];

        return to_route('admin.size.index')->withNotify($notify);
    }

    public function show(Size $size)
    {
        return view('admin.sample.sizes.show', compact('size'));
    }

    public function edit(Size $size)
    {
        return view('admin.sample.sizes.edit', array_merge(compact('size'), $this->lookups($size)));
    }

    public function update(SizeRequest $request, Size $size)
    {
        $size->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Size successfully updated'];

        return to_route('admin.size.index')->withNotify($notify);
    }

    public function destroy(Size $size)
    {
        try {
            $size->update(['deleted_id' => auth('admin')->id()]);
            $size->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Size is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Size deleted successfully'];

        return to_route('admin.size.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Size $item = null): array
    {
        return [

        ];
    }
}
