<?php

namespace App\Http\Controllers\Admin\Warehouse;

use Illuminate\Http\Request;
use App\Models\Warehouse\Warehouse;
use App\Http\Controllers\Controller;


class WarehouseController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'                    => null,
            'Name'                  => 'name',
            'Mobile'                => 'mobile',
            'Email'                 => 'email',
            'Address'               => 'address',
            'Contact Person'        => 'contact_person_name',
            'Contact Person Mobile' => 'contact_person_mobile',
            'Entry User'            => 'entryuser.name',
            'Status'                => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Warehouse::query()
            ->with(['entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['name', 'mobile', 'email', 'address', 'contact_person_name', 'contact_person_mobile']);
        // no date column on this table — the range filter is deliberately absent.

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Warehouse List')) {
            return $file;
        }

        $data['warehouses'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.warehouses.warehouses.inc.table', $data)) {
            return $response;
        }

        return view('admin.warehouses.warehouses.view', $data);
    }


    public function create()
    {
        return view('admin.warehouses.warehouses.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
        ]);

        Warehouse::create(array_merge($this->safeInput($request), [
            'entry_id' => auth('admin')->user()->id,
            'status' => 'Active'
        ]));

        $notify[] = ['success', 'Warehouse successfully Added'];
        return to_route('admin.warehouse.index')->withNotify($notify);
    }

    public function show(Warehouse $warehouse)
    {
        return view('admin.warehouses.warehouses.show', compact('warehouse'));
    }

    public function edit(Warehouse $warehouse)
    {
        return view('admin.warehouses.warehouses.edit', compact('warehouse'));
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        $request->validate([
            'name' => 'required',
        ]);

        $warehouse->update(array_merge($this->safeInput($request), [
            'edit_id' => auth('admin')->user()->id,
            'edit_at' => now(),
        ]));

        $notify[] = ['success', 'Warehouse successfully Updated'];
        return to_route('admin.warehouse.index')->withNotify($notify);
    }

    public function destroy(Warehouse $warehouse)
    {
        $warehouse->delete();
        $notify[] = ['success', "Warehouse deleted successfully"];
        return back()->withNotify($notify);
    }
}
