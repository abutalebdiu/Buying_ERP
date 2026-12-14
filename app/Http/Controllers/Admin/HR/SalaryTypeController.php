<?php

namespace App\Http\Controllers\Admin\HR;

use Illuminate\Http\Request;
use App\Models\HR\SalaryType;
use App\Http\Controllers\Controller;

class SalaryTypeController extends Controller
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
        ];
    }

    public function index(Request $request)
    {
        $query = SalaryType::active()
            ->latest();

        $this->applySearch($request, $query, ['name']);

        $data['salarytypes'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.salarytypes.inc.table', $data)) {
            return $response;
        }

        return view('admin.hr.salarytypes.index', $data);
    }


    public function create()
    {
        return view('admin.hr.salarytypes.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('salary_types', 'name')->where(fn ($q) => $q->where('status', '!=', 'Deleted'))]
        ]);

        SalaryType::create(array_merge($this->safeInput($request), [
            'entry_id'  => auth('admin')->user()->id,
            'status'    => 'Active'
        ]));

        $notify[] = ['success', 'Salary Type successfully Added'];
        return to_route('admin.salarytype.index')->withNotify($notify);
    }

    public function show(SalaryType $salarytype)
    {
        return view('admin.hr.salarytypes.show', compact('salaryType'));
    }

    public function edit(SalaryType $salarytype)
    {
        return view('admin.hr.salarytypes.edit', compact('salarytype'));
    }

    public function update(Request $request, SalaryType $salarytype)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('salary_types', 'name')->ignore($salarytype->id)->where(fn ($q) => $q->where('status', '!=', 'Deleted'))],
        ]);

        $salarytype->update(array_merge($this->safeInput($request), [
            'edit_id' => auth('admin')->user()->id,
            'edit_at' => now(),
        ]));

        $notify[] = ['success', 'Salary Type successfully Updated'];
        return to_route('admin.salarytype.index')->withNotify($notify);
    }

    public function destroy(SalaryType $salarytype)
    {
        $salarytype->delete();
        $notify[] = ['success', "Salary Type deleted successfully"];
        return back()->withNotify($notify);
    }
}
