<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HR\HolidayRequest;
use App\Models\HR\Holiday;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Holidays — made by `php artisan erp:make-crud holidays --module=HR`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class HolidayController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Date' => 'holiday_on',
            'Holiday' => 'name',
            'Type' => 'type',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Holiday::query()
            ->with(['entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Holiday List')) {
            return $file;
        }

        $data['holidays'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.holidays.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Holiday::count();

        return view('admin.hr.holidays.view', $data);
    }

    public function create()
    {
        return view('admin.hr.holidays.create', $this->lookups());
    }

    public function store(HolidayRequest $request)
    {
        Holiday::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Holiday successfully added'];

        return $this->backTo('admin.holiday.index')->withNotify($notify);
    }

    public function show(Holiday $holiday)
    {
        $related = [];

        return view('admin.hr.holidays.show', compact('holiday', 'related'));
    }

    public function edit(Holiday $holiday)
    {
        return view('admin.hr.holidays.edit', array_merge(compact('holiday'), $this->lookups($holiday)));
    }

    public function update(HolidayRequest $request, Holiday $holiday)
    {
        $holiday->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Holiday successfully updated'];

        return $this->backTo('admin.holiday.index')->withNotify($notify);
    }

    public function destroy(Holiday $holiday)
    {
        try {
            $holiday->update(['deleted_id' => auth('admin')->id()]);
            $holiday->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Holiday is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Holiday deleted successfully'];

        return $this->backTo('admin.holiday.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Holiday $item = null): array
    {
        return [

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
