<?php

namespace App\Http\Controllers\Admin\Merchandising;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Merchandising\DelayReasonRequest;
use App\Models\Merchandising\DelayReason;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Delay Reasons — made by `php artisan erp:make-crud delay_reasons --module=Merchandising`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class DelayReasonController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Name' => 'name',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = DelayReason::query()
            ->with(['entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Delay Reason List')) {
            return $file;
        }

        $data['delayreasons'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.merchandising.delayreasons.inc.table', $data)) {
            return $response;
        }

        $data['total'] = DelayReason::count();

        return view('admin.merchandising.delayreasons.view', $data);
    }

    public function create()
    {
        return view('admin.merchandising.delayreasons.create', $this->lookups());
    }

    public function store(DelayReasonRequest $request)
    {
        DelayReason::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Delay Reason successfully added'];

        return to_route('admin.delayreason.index')->withNotify($notify);
    }

    public function show(DelayReason $delayreason)
    {
        return view('admin.merchandising.delayreasons.show', compact('delayreason'));
    }

    public function edit(DelayReason $delayreason)
    {
        return view('admin.merchandising.delayreasons.edit', array_merge(compact('delayreason'), $this->lookups($delayreason)));
    }

    public function update(DelayReasonRequest $request, DelayReason $delayreason)
    {
        $delayreason->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Delay Reason successfully updated'];

        return to_route('admin.delayreason.index')->withNotify($notify);
    }

    public function destroy(DelayReason $delayreason)
    {
        try {
            $delayreason->update(['deleted_id' => auth('admin')->id()]);
            $delayreason->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Delay Reason is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Delay Reason deleted successfully'];

        return to_route('admin.delayreason.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?DelayReason $item = null): array
    {
        return [

        ];
    }
}
