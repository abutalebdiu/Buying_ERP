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
            'Reg. No.' => 'reg_no',
            'Model' => 'model',
            'Driver' => 'driver.name',
            'Fitness Expires On' => 'fitness_expires_on',
            'Tax Token Expires On' => 'tax_token_expires_on',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Vehicle::query()
            ->with(['entryuser:id,name', 'driver'])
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

        return to_route('admin.vehicle.index')->withNotify($notify);
    }

    public function show(Vehicle $vehicle)
    {
        return view('admin.hr.vehicles.show', compact('vehicle'));
    }

    public function edit(Vehicle $vehicle)
    {
        return view('admin.hr.vehicles.edit', array_merge(compact('vehicle'), $this->lookups($vehicle)));
    }

    public function update(VehicleRequest $request, Vehicle $vehicle)
    {
        $vehicle->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Vehicle successfully updated'];

        return to_route('admin.vehicle.index')->withNotify($notify);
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

        return to_route('admin.vehicle.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Vehicle $item = null): array
    {
        return [
            'driverOptions' => DB::table('employees')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->driver_id))
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
        ];
    }
}
