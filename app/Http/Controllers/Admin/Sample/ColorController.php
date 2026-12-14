<?php

namespace App\Http\Controllers\Admin\Sample;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sample\ColorRequest;
use App\Models\Sample\Color;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Colors — made by `php artisan erp:make-crud colors --module=Sample`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class ColorController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Name' => 'name',
            'Pantone' => 'pantone',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Color::query()
            ->with(['entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'name', 'pantone']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Color List')) {
            return $file;
        }

        $data['colors'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sample.colors.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Color::count();

        return view('admin.sample.colors.view', $data);
    }

    public function create()
    {
        return view('admin.sample.colors.create', $this->lookups());
    }

    public function store(ColorRequest $request)
    {
        Color::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Color successfully added'];

        return to_route('admin.color.index')->withNotify($notify);
    }

    public function show(Color $color)
    {
        return view('admin.sample.colors.show', compact('color'));
    }

    public function edit(Color $color)
    {
        return view('admin.sample.colors.edit', array_merge(compact('color'), $this->lookups($color)));
    }

    public function update(ColorRequest $request, Color $color)
    {
        $color->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Color successfully updated'];

        return to_route('admin.color.index')->withNotify($notify);
    }

    public function destroy(Color $color)
    {
        try {
            $color->update(['deleted_id' => auth('admin')->id()]);
            $color->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Color is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Color deleted successfully'];

        return to_route('admin.color.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Color $item = null): array
    {
        return [

        ];
    }
}
