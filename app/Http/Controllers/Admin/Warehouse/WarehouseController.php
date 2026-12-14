<?php

namespace App\Http\Controllers\Admin\Warehouse;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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

    /** The warehouse form's rules; code, kind and branch come from design 7.8. */
    protected function rules(?Warehouse $warehouse = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9][A-Za-z0-9._\/-]*$/', Rule::unique('warehouses', 'code')->ignore($warehouse?->id)],
            'type' => ['required', Rule::in(array_keys(\App\Support\Inventory::WAREHOUSE_TYPES))],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->whereNull('deleted_at')],
            'mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'contact_person_name' => ['nullable', 'string', 'max:255'],
            'contact_person_mobile' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function store(Request $request)
    {
        $request->validate($this->rules(), ['code.regex' => __('Use letters, digits, dot, dash, slash or underscore.')]);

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
        $request->validate($this->rules($warehouse), ['code.regex' => __('Use letters, digits, dot, dash, slash or underscore.')]);

        $warehouse->update(array_merge($this->safeInput($request), [
            'edit_id' => auth('admin')->user()->id,
            'edit_at' => now(),
        ]));

        $notify[] = ['success', 'Warehouse successfully Updated'];
        return to_route('admin.warehouse.index')->withNotify($notify);
    }

    public function destroy(Warehouse $warehouse)
    {
        // A warehouse that holds or has held stock stays: its history points at it.
        $used = DB::table('bins')->where('warehouse_id', $warehouse->id)->exists()
            || DB::table('stock_movements')->where('warehouse_id', $warehouse->id)->exists()
            || DB::table('grns')->where('warehouse_id', $warehouse->id)->exists()
            || DB::table('stock_transfers')->where('from_warehouse_id', $warehouse->id)->orWhere('to_warehouse_id', $warehouse->id)->exists()
            || DB::table('stocktakes')->where('warehouse_id', $warehouse->id)->exists()
            || DB::table('reservations')->where('warehouse_id', $warehouse->id)->exists()
            || DB::table('product_stocks')->where('warehouse_id', $warehouse->id)->exists();
        if ($used) {
            $notify[] = ['error', __('This warehouse has bins or stock records, so it cannot be deleted. Set it Inactive instead.')];
            return back()->withNotify($notify);
        }

        $warehouse->delete();
        $notify[] = ['success', "Warehouse deleted successfully"];
        return back()->withNotify($notify);
    }
}
