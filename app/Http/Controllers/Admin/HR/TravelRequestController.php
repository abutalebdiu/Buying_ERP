<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HR\TravelRequestRequest;
use App\Models\HR\TravelRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Office Travel — made by `php artisan erp:make-crud travel_requests --module=HR`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class TravelRequestController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Employee' => 'employee.emp_id',
            'Purpose' => 'purpose',
            'Destination' => 'destination',
            'From' => 'from_on',
            'To' => 'to_on',
            'Travel By' => 'travel_mode',
            'Office Vehicle' => 'vehicle.reg_no',
            'Expected Cost (BDT)' => 'estimated_cost',
            'Advance (BDT)' => 'advance',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = TravelRequest::query()
            ->with(['entryuser:id,name', 'employee', 'vehicle'])
            ->latest();

        $this->applySearch($request, $query, ['purpose', 'destination']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Trip List')) {
            return $file;
        }

        $data['travelrequests'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.travelrequests.inc.table', $data)) {
            return $response;
        }

        $data['total'] = TravelRequest::count();

        return view('admin.hr.travelrequests.view', $data);
    }

    public function create()
    {
        return view('admin.hr.travelrequests.create', $this->lookups());
    }

    public function store(TravelRequestRequest $request)
    {
        TravelRequest::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Trip successfully added'];

        return $this->backTo('admin.travelrequest.index')->withNotify($notify);
    }

    public function show(TravelRequest $travelrequest)
    {
        $related = [];

        return view('admin.hr.travelrequests.show', compact('travelrequest', 'related'));
    }

    public function edit(TravelRequest $travelrequest)
    {
        return view('admin.hr.travelrequests.edit', array_merge(compact('travelrequest'), $this->lookups($travelrequest)));
    }

    public function update(TravelRequestRequest $request, TravelRequest $travelrequest)
    {
        $travelrequest->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Trip successfully updated'];

        return $this->backTo('admin.travelrequest.index')->withNotify($notify);
    }

    public function destroy(TravelRequest $travelrequest)
    {
        try {
            $travelrequest->update(['deleted_id' => auth('admin')->id()]);
            $travelrequest->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Trip is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Trip deleted successfully'];

        return $this->backTo('admin.travelrequest.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?TravelRequest $item = null): array
    {
        return [
            'employeeOptions' => DB::table('employees')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->employee_id))
                ->orderBy('emp_id')->get(['id', 'emp_id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->emp_id, $r->name])->filter()->implode(' - ')]),
            'vehicleOptions' => DB::table('vehicles')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->vehicle_id))
                ->orderBy('reg_no')->get(['id', 'reg_no'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->reg_no]),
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
