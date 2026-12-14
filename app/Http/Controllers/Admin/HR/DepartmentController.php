<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\Department;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.hr.departments.index', [
            'departments' => Department::withCount(['employees' => fn ($q) => $q->where('status', 'Active')])
                ->orderBy('position')->orderBy('name')
                ->paginate(\App\Lib\PageOf::perPage($request))->withQueryString(),
        ]);
    }

    public function store(Request $request)
    {
        Department::create($this->validated($request));

        return back()->withNotify([['success', 'Department added']]);
    }

    public function update(Request $request, Department $department)
    {
        $department->update($this->validated($request, $department));

        return back()->withNotify([['success', 'Department updated']]);
    }

    public function destroy(Department $department)
    {
        if ($department->employees()->exists()) {
            return back()->withNotify([['error', 'Move its employees to another department first.']]);
        }

        $department->delete();

        return back()->withNotify([['success', 'Department deleted']]);
    }

    private function validated(Request $request, ?Department $department = null): array
    {
        return $request->validate([
            'name'     => ['required', 'string', 'min:2', 'max:100', Rule::unique('departments', 'name')->ignore($department?->id)],
            'position' => 'required|integer|min:0|max:999',
            'status'   => 'required|in:Active,Inactive',
        ], [], ['position' => 'order']);
    }
}
