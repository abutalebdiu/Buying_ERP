<?php


namespace App\Http\Controllers\Admin\Account;

use Illuminate\Http\Request;
use App\Models\Account\ModuleType;
use App\Http\Controllers\Controller;


class ModuleTypeController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /**
     * Lookup table: ajax, search and pagination only.
     *
     * No PDF/Excel and no date range — this table has neither a business date
     * column nor the row count to make either worth the routes and permissions.
     * Say the word and both are four lines away.
     */
    /** Header text => column for click-to-sort (App\Lib\ListSort); this list has no export map to derive them from. */
    protected function sortableColumns(): array
    {
        return [
            'Name' => 'name',
            'Status' => 'status',
            'Short Code' => 'short_code',
        ];
    }

    public function index(Request $request)
    {
        $query = ModuleType::query()
            ->latest();

        $this->applySearch($request, $query, ['name', 'short_code']);

        $data['moduletypes'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.moduletypes.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.moduletypes.view', $data);
    }


    public function create()
    {
        return view('admin.accounts.moduletypes.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('module_types', 'name')->where(fn ($q) => $q->where('status', '!=', 'Deleted'))],
            'short_code' => 'required|string|max:10',
        ]);

        ModuleType::create(array_merge($this->safeInput($request), [
            'entry_id' => auth('admin')->user()->id,
            'status' => 'Active'
        ]));

        $notify[] = ['success', 'Module Type successfully Added'];
        return to_route('admin.moduletype.index')->withNotify($notify);
    }

    public function show(ModuleType $moduleType)
    {
        return view('admin.ModuleType.show', compact('moduleType'));
    }

    public function edit(ModuleType $moduletype)
    {
        return view('admin.accounts.moduletypes.edit', compact('moduletype'));
    }

    public function update(Request $request, ModuleType $moduletype)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('module_types', 'name')->ignore($moduletype->id)->where(fn ($q) => $q->where('status', '!=', 'Deleted'))],
            'short_code' => 'required|string|max:10',
        ]);

        $moduletype->update(array_merge($this->safeInput($request), [
            'edit_id' => auth('admin')->user()->id,
            'edit_at' => now(),
        ]));

        $notify[] = ['success', 'ModuleType successfully Updated'];
        return to_route('admin.moduletype.index')->withNotify($notify);
    }

    public function destroy(ModuleType $moduletype)
    {
        $moduleType->delete();
        $notify[] = ['success', "Module Type deleted successfully"];
        return back()->withNotify($notify);
    }
}
