<?php

namespace App\Http\Controllers\Admin\Asset;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Asset\AssetMaintenanceRequest;
use App\Models\Asset\AssetMaintenance;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Asset Repairs and Services — made by `php artisan erp:make-crud asset_maintenances --module=Asset`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class AssetMaintenanceController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Asset' => 'asset.code',
            'Type' => 'type',
            'Service Provider' => 'vendor.code',
            'Work Done' => 'work_done',
            'Serviced On' => 'serviced_on',
            'Cost (BDT)' => 'cost',
            'Bill No.' => 'invoice_no',
            'Next Service Due' => 'next_due_on',
            'Paid by Expense (optional)' => 'expense.invoice_no',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = AssetMaintenance::query()
            ->with(['entryuser:id,name', 'asset', 'vendor', 'expense'])
            ->latest();

        $this->applySearch($request, $query, ['work_done', 'invoice_no']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Asset Repair or Service List')) {
            return $file;
        }

        $data['assetmaintenances'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.asset.assetmaintenances.inc.table', $data)) {
            return $response;
        }

        $data['total'] = AssetMaintenance::count();

        return view('admin.asset.assetmaintenances.view', $data);
    }

    public function create()
    {
        return view('admin.asset.assetmaintenances.create', $this->lookups());
    }

    public function store(AssetMaintenanceRequest $request)
    {
        AssetMaintenance::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Asset Repair or Service successfully added'];

        return $this->backTo('admin.assetmaintenance.index')->withNotify($notify);
    }

    public function show(AssetMaintenance $assetmaintenance)
    {
        $related = [];

        return view('admin.asset.assetmaintenances.show', compact('assetmaintenance', 'related'));
    }

    public function edit(AssetMaintenance $assetmaintenance)
    {
        return view('admin.asset.assetmaintenances.edit', array_merge(compact('assetmaintenance'), $this->lookups($assetmaintenance)));
    }

    public function update(AssetMaintenanceRequest $request, AssetMaintenance $assetmaintenance)
    {
        $assetmaintenance->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Asset Repair or Service successfully updated'];

        return $this->backTo('admin.assetmaintenance.index')->withNotify($notify);
    }

    public function destroy(AssetMaintenance $assetmaintenance)
    {
        try {
            $assetmaintenance->update(['deleted_id' => auth('admin')->id()]);
            $assetmaintenance->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Asset Repair or Service is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Asset Repair or Service deleted successfully'];

        return $this->backTo('admin.assetmaintenance.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?AssetMaintenance $item = null): array
    {
        return [
            'assetOptions' => DB::table('assets')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->asset_id))
                ->orderBy('code')->get(['id', 'code', 'title'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->title])->filter()->implode(' - ')]),
            'vendorOptions' => DB::table('users')
                ->whereIn('type', ['service', 'supplier', 'transport'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->vendor_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'expenseOptions' => DB::table('expenses')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->expense_id))
                ->orderBy('invoice_no')->get(['id', 'invoice_no'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->invoice_no]),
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
