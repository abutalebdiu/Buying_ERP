<?php

namespace App\Http\Controllers\Admin\Asset;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Asset\AssetCustodyRequest;
use App\Models\Asset\AssetCustody;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Asset Handovers — made by `php artisan erp:make-crud asset_custodies --module=Asset`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class AssetCustodyController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Asset' => 'asset.code',
            'Given To' => 'employee.emp_id',
            'Quantity' => 'qty',
            'Kept At' => 'location',
            'Purpose' => 'purpose',
            'Given On' => 'given_on',
            'Condition When Given' => 'condition_out',
            'Returned On (blank: still held)' => 'returned_on',
            'Condition on Return' => 'condition_in',
            'Return Note' => 'return_note',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = AssetCustody::query()
            ->with(['entryuser:id,name', 'asset', 'employee'])
            ->latest();

        $this->applySearch($request, $query, ['location', 'purpose', 'return_note']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Asset Handover List')) {
            return $file;
        }

        $data['assetcustodies'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.asset.assetcustodies.inc.table', $data)) {
            return $response;
        }

        $data['total'] = AssetCustody::count();

        return view('admin.asset.assetcustodies.view', $data);
    }

    public function create()
    {
        return view('admin.asset.assetcustodies.create', $this->lookups());
    }

    public function store(AssetCustodyRequest $request)
    {
        AssetCustody::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Asset Handover successfully added'];

        return $this->backTo('admin.assetcustody.index')->withNotify($notify);
    }

    public function show(AssetCustody $assetcustody)
    {
        $related = [];

        return view('admin.asset.assetcustodies.show', compact('assetcustody', 'related'));
    }

    public function edit(AssetCustody $assetcustody)
    {
        return view('admin.asset.assetcustodies.edit', array_merge(compact('assetcustody'), $this->lookups($assetcustody)));
    }

    public function update(AssetCustodyRequest $request, AssetCustody $assetcustody)
    {
        $assetcustody->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Asset Handover successfully updated'];

        return $this->backTo('admin.assetcustody.index')->withNotify($notify);
    }

    public function destroy(AssetCustody $assetcustody)
    {
        try {
            $assetcustody->update(['deleted_id' => auth('admin')->id()]);
            $assetcustody->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Asset Handover is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Asset Handover deleted successfully'];

        return $this->backTo('admin.assetcustody.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?AssetCustody $item = null): array
    {
        return [
            'assetOptions' => DB::table('assets')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->asset_id))
                ->orderBy('code')->get(['id', 'code', 'title'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->title])->filter()->implode(' - ')]),
            'employeeOptions' => DB::table('employees')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->employee_id))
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
