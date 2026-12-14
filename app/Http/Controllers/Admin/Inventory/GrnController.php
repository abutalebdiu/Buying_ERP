<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Inventory\GrnRequest;
use App\Models\Inventory\Grn;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * GRNs — made by `php artisan erp:make-crud grns --module=Inventory`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class GrnController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Warehouse' => 'warehouse.code',
            'Supplier' => 'supplier.code',
            'Purchase' => 'purchase.id',
            'Material Booking' => 'materialBooking.code',
            'Received On' => 'received_on',
            'Supplier Challan No.' => 'challan_no',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Grn::query()
            ->with(['entryuser:id,name', 'warehouse', 'supplier', 'purchase', 'materialBooking'])
            ->latest();

        $this->applySearch($request, $query, ['challan_no']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'GRN List')) {
            return $file;
        }

        $data['grns'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.inventory.grns.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Grn::count();

        return view('admin.inventory.grns.view', $data);
    }

    public function create()
    {
        return view('admin.inventory.grns.create', $this->lookups());
    }

    public function store(GrnRequest $request)
    {
        Grn::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'GRN successfully added'];

        return $this->backTo('admin.grn.index')->withNotify($notify);
    }

    public function show(Grn $grn)
    {
        $related = [
            'grn_lines' => \App\Models\Inventory\GrnLine::query()->where('grn_id', $grn->id)->latest('id')->get(),
            'invoice_matches' => \App\Models\Inventory\InvoiceMatch::query()->where('grn_id', $grn->id)->latest('id')->get(),
        ];

        return view('admin.inventory.grns.show', compact('grn', 'related'));
    }

    public function edit(Grn $grn)
    {
        return view('admin.inventory.grns.edit', array_merge(compact('grn'), $this->lookups($grn)));
    }

    public function update(GrnRequest $request, Grn $grn)
    {
        $grn->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'GRN successfully updated'];

        return $this->backTo('admin.grn.index')->withNotify($notify);
    }

    public function destroy(Grn $grn)
    {
        try {
            $grn->update(['deleted_id' => auth('admin')->id()]);
            $grn->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This GRN is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'GRN deleted successfully'];

        return $this->backTo('admin.grn.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Grn $item = null): array
    {
        return [
            'warehouseOptions' => DB::table('warehouses')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->warehouse_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'supplierOptions' => DB::table('users')
                ->whereIn('type', ['supplier', 'factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->supplier_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'purchaseOptions' => DB::table('purchses')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->purchase_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(pid, concat(\'Purchase #\', id)), ifnull(concat(\' - \', (select code from users where users.id = purchses.supplier_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'materialBookingOptions' => DB::table('material_bookings')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->material_booking_id))
                ->orderBy('code')->get(['id', 'code'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->code]),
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
