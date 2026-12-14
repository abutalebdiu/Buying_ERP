<?php

namespace App\Http\Controllers\Admin\Sample;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sample\SampleTypeRequest;
use App\Models\Sample\SampleType;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Sample Types — made by `php artisan erp:make-crud sample_types --module=Sample`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class SampleTypeController extends Controller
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
        $query = SampleType::query()
            ->with(['entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Sample Type List')) {
            return $file;
        }

        $data['sampletypes'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sample.sampletypes.inc.table', $data)) {
            return $response;
        }

        $data['total'] = SampleType::count();

        return view('admin.sample.sampletypes.view', $data);
    }

    public function create()
    {
        return view('admin.sample.sampletypes.create', $this->lookups());
    }

    public function store(SampleTypeRequest $request)
    {
        SampleType::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Sample Type successfully added'];

        return to_route('admin.sampletype.index')->withNotify($notify);
    }

    public function show(SampleType $sampletype)
    {
        return view('admin.sample.sampletypes.show', compact('sampletype'));
    }

    public function edit(SampleType $sampletype)
    {
        return view('admin.sample.sampletypes.edit', array_merge(compact('sampletype'), $this->lookups($sampletype)));
    }

    public function update(SampleTypeRequest $request, SampleType $sampletype)
    {
        $sampletype->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Sample Type successfully updated'];

        return to_route('admin.sampletype.index')->withNotify($notify);
    }

    public function destroy(SampleType $sampletype)
    {
        try {
            $sampletype->update(['deleted_id' => auth('admin')->id()]);
            $sampletype->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Sample Type is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Sample Type deleted successfully'];

        return to_route('admin.sampletype.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?SampleType $item = null): array
    {
        return [

        ];
    }
}
