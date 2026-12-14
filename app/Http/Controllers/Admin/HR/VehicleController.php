<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HR\VehicleRequest;
use App\Models\HR\Vehicle;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Vehicles — made by `php artisan erp:make-crud vehicles --module=HR`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class VehicleController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Registration No.' => 'reg_no',
            'Make & Model' => 'model',
            'Fuel' => 'fuel_type',
            'Branch' => 'branch.code',
            'Fixed Asset (optional)' => 'asset.code',
            'Driver' => 'driver.emp_id',
            'Fitness Expires On' => 'fitness_expires_on',
            'Tax Token Expires On' => 'tax_token_expires_on',
            'Insurance Expires On' => 'insurance_expires_on',
            'Route Permit Expires On' => 'route_permit_expires_on',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Vehicle::query()
            ->with(['entryuser:id,name', 'branch', 'asset', 'driver'])
            ->latest();

        $this->applySearch($request, $query, ['reg_no', 'model']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Vehicle List')) {
            return $file;
        }

        $data['vehicles'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.vehicles.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Vehicle::count();

        return view('admin.hr.vehicles.view', $data);
    }

    public function create()
    {
        return view('admin.hr.vehicles.create', $this->lookups());
    }

    public function store(VehicleRequest $request)
    {
        Vehicle::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Vehicle successfully added'];

        return $this->backTo('admin.vehicle.index')->withNotify($notify);
    }

    public function show(Vehicle $vehicle)
    {
        $related = [
            'travel_requests' => \App\Models\HR\TravelRequest::query()->where('vehicle_id', $vehicle->id)->latest('id')->get(),
        ];

        return view('admin.hr.vehicles.show', compact('vehicle', 'related'));
    }

    public function edit(Vehicle $vehicle)
    {
        return view('admin.hr.vehicles.edit', array_merge(compact('vehicle'), $this->lookups($vehicle)));
    }

    public function update(VehicleRequest $request, Vehicle $vehicle)
    {
        $vehicle->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Vehicle successfully updated'];

        return $this->backTo('admin.vehicle.index')->withNotify($notify);
    }

    public function destroy(Vehicle $vehicle)
    {
        try {
            $vehicle->update(['deleted_id' => auth('admin')->id()]);
            $vehicle->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Vehicle is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Vehicle deleted successfully'];

        return $this->backTo('admin.vehicle.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Vehicle $item = null): array
    {
        return [
            'branchOptions' => DB::table('branches')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->branch_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'assetOptions' => DB::table('assets')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->asset_id))
                ->orderBy('code')->get(['id', 'code', 'title'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->title])->filter()->implode(' - ')]),
            'driverOptions' => DB::table('employees')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->driver_id))
                ->orderBy('emp_id')->get(['id', 'emp_id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->emp_id, $r->name])->filter()->implode(' - ')]),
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
