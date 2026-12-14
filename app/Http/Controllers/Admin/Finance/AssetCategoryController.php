<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\AssetCategoryRequest;
use App\Models\Finance\AssetCategory;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Asset Categories — made by `php artisan erp:make-crud asset_categories --module=Finance`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class AssetCategoryController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Name' => 'name',
            'Depreciation Method' => 'depreciation_method',
            'Rate' => 'rate',
            'Useful Life' => 'useful_life',
            'Ledger Account' => 'ledgerAccount.code',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = AssetCategory::query()
            ->with(['entryuser:id,name', 'ledgerAccount'])
            ->latest();

        $this->applySearch($request, $query, ['name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Asset Category List')) {
            return $file;
        }

        $data['assetcategories'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.finance.assetcategories.inc.table', $data)) {
            return $response;
        }

        $data['total'] = AssetCategory::count();

        return view('admin.finance.assetcategories.view', $data);
    }

    public function create()
    {
        return view('admin.finance.assetcategories.create', $this->lookups());
    }

    public function store(AssetCategoryRequest $request)
    {
        AssetCategory::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Asset Category successfully added'];

        return to_route('admin.assetcategory.index')->withNotify($notify);
    }

    public function show(AssetCategory $assetcategory)
    {
        return view('admin.finance.assetcategories.show', compact('assetcategory'));
    }

    public function edit(AssetCategory $assetcategory)
    {
        return view('admin.finance.assetcategories.edit', array_merge(compact('assetcategory'), $this->lookups($assetcategory)));
    }

    public function update(AssetCategoryRequest $request, AssetCategory $assetcategory)
    {
        $assetcategory->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Asset Category successfully updated'];

        return to_route('admin.assetcategory.index')->withNotify($notify);
    }

    public function destroy(AssetCategory $assetcategory)
    {
        try {
            $assetcategory->update(['deleted_id' => auth('admin')->id()]);
            $assetcategory->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Asset Category is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Asset Category deleted successfully'];

        return to_route('admin.assetcategory.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?AssetCategory $item = null): array
    {
        return [
            'ledgerAccountOptions' => DB::table('ledger_accounts')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->ledger_account_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
        ];
    }
}
