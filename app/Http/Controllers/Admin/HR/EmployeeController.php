<?php

namespace App\Http\Controllers\Admin\HR;

use App\Models\HR\Employee;
use Illuminate\Http\Request;
use App\Models\HR\Department;

use App\Http\Controllers\Controller;

class EmployeeController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'          => null,
            'Employee ID' => 'emp_id',
            'Name'        => 'name',
            'Department'  => 'department.name',
            'Mobile'      => 'mobile',
            'Designation' => 'designation',
            'Join Date'   => 'joindate',
            'Salary'      => fn ($e) => number_format((float) $e->salary_amount, 2),
            'Status'      => 'status',
        ];
    }

    public function index(Request $request)
    {
        $status = in_array($request->status, ['Active', 'Inactive', 'All'], true) ? $request->status : 'Active';

        $query = Employee::query()->with(['department:id,name'])
            ->when($status !== 'All', fn ($q) => $q->where('status', $status));

        if ($request->department_id === 'none') {
            $query->where(fn ($q) => $q->whereNull('department_id')->orWhereNotIn('department_id', Department::select('id')));
        } elseif ($request->filled('department_id')) {
            $query->where('department_id', (int) $request->department_id);
        }

        $this->applySearch($request, $query, ['emp_id', 'name', 'mobile', 'designation', 'department.name']);

        // Counted before ordering, so each heading shows its whole department
        // even when the list runs over several pages.
        $counts = (clone $query)->reorder()->selectRaw('department_id, COUNT(*) AS total, COALESCE(SUM(salary_amount), 0) AS salary')
            ->groupBy('department_id')->get()->keyBy(fn ($r) => (int) $r->department_id);

        // Department by department (in their set order, unassigned last), then by employee ID.
        $place = fn (string $column) => Department::select($column)->whereColumn('departments.id', 'employees.department_id')->limit(1);

        $query->orderByRaw('(SELECT COUNT(*) FROM departments d WHERE d.id = employees.department_id) = 0')
            ->orderBy($place('position'))->orderBy($place('name'))
            ->orderByRaw('LENGTH(emp_id), emp_id')->orderBy('name');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Employee List')) {
            return $file;
        }

        $data['Employees']   = $this->paginateFor($request, $query);
        $data['counts']      = $counts;
        $data['totalSalary'] = (float) $counts->sum('salary');

        if ($response = $this->ajaxTable($request, 'admin.hr.employees.inc.table', $data)) {
            return $response;
        }

        $data['departments'] = Department::withCount(['employees' => fn ($q) => $q->where('status', 'Active')])
            ->orderBy('position')->orderBy('name')->get();
        $data['unassigned'] = Employee::active()->where(fn ($q) => $q->whereNull('department_id')->orWhereNotIn('department_id', Department::select('id')))->count();

        return view('admin.hr.employees.view', $data);
    }

    /**
     * Opens the employee's portal as that employee, keeping the admin signed in.
     * The portal shows a bar with the way back.
     */
    public function portal(Employee $employee)
    {
        if ($employee->status !== 'Active') {
            return back()->withNotify([['error', 'Only an active employee has a portal.']]);
        }

        \Illuminate\Support\Facades\Auth::guard('employee')->login($employee);
        session([\App\Http\Middleware\EmployeeAuthenticate::VIEWING => auth('admin')->id()]);

        return to_route('employee.dashboard')->withNotify([['success', 'You are viewing the portal of ' . $employee->name]]);
    }

    public function create()
    {
        return view('admin.hr.employees.create', ['departments' => $this->departmentChoices()] + $this->placeChoices());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $employee = Employee::create($data + ['entry_id' => auth('admin')->id(), 'status' => 'Active']);
        $this->saveAttachment($employee, $request);

        return to_route('admin.employee.index')->withNotify([['success', 'Employee successfully Added']]);
    }

    public function show(Employee $employee)
    {
        $employee->load('department');
        $stats = \App\Lib\EmployeeStatistics::build($employee);

        return view('admin.hr.employees.show', compact('employee', 'stats'));
    }

    public function edit(Employee $employee)
    {
        return view('admin.hr.employees.edit', ['employee' => $employee, 'departments' => $this->departmentChoices($employee)] + $this->placeChoices($employee));
    }

    /**
     * Designations, branches and cost centers (the budget's "department") to pick from: active ones, plus the
     * ones the employee already has. Cost centers carry their branch so the form can narrow the list.
     */
    private function placeChoices(?Employee $employee = null): array
    {
        $live = fn (string $table, string $current) => \Illuminate\Support\Facades\DB::table($table)->whereNull('deleted_at')
            ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', (int) $employee?->$current));

        return [
            'designations' => $live('designations', 'designation_id')->orderBy('name')->get(['id', 'name', 'grade', 'department_id']),
            'branches' => $live('branches', 'branch_id')->orderBy('name')->get(['id', 'code', 'name']),
            'costCenters' => $live('cost_centers', 'cost_center_id')->orderBy('code')->get(['id', 'code', 'name', 'branch_id', 'department_id']),
        ];
    }

    /** Active departments, plus the one the employee is already in. */
    private function departmentChoices(?Employee $employee = null)
    {
        return Department::where('status', 'Active')->orWhere('id', (int) $employee?->department_id)
            ->orderBy('position')->orderBy('name')->get(['id', 'name']);
    }

    public function update(Request $request, Employee $employee)
    {
        $data = $this->validated($request, $employee);

        $employee->update($data + ['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
        $this->saveAttachment($employee, $request);

        return to_route('admin.employee.index')->withNotify([['success', 'Employee successfully Updated']]);
    }

    /**
     * Only the fields listed here are saved. The portal password is optional: a
     * blank box means "leave it alone", or saving the form would lock the
     * employee out.
     */
    private function validated(Request $request, ?Employee $employee = null): array
    {
        $others = fn (string $column) => \Illuminate\Validation\Rule::unique('employees', $column)->ignore($employee?->id)->whereNull('deleted_at');

        $request->merge([
            'mobile'            => $this->digits($request->mobile),
            'emergency_contact' => $this->digits($request->emergency_contact),
            'nid'               => $this->digits($request->nid),
        ]);

        // A department is compulsory once there is one to choose.
        $department = Department::where('status', 'Active')->exists() ? 'required' : 'nullable';
        // A number saved before these rules stays acceptable until it is changed.
        $mobile = fn (string $field) => $employee && $request->$field === $this->digits($employee->$field)
            ? 'max:20' : 'regex:/^(\+?88)?01[3-9]\d{8}$/';

        $data = $request->validate([
            'emp_id'                 => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-_\/]+$/', $others('emp_id')],
            'name'                   => 'required|string|min:2|max:100',
            'designation'            => 'nullable|string|max:100|required_without:designation_id',
            'designation_id'         => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('designations', 'id')->whereNull('deleted_at')],
            'branch_id'              => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('branches', 'id')->whereNull('deleted_at')],
            'cost_center_id'         => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('cost_centers', 'id')->whereNull('deleted_at')],
            'department_id'          => $department . '|exists:departments,id',
            'joindate'               => 'nullable|date|before_or_equal:' . now()->addYear()->toDateString(),
            'type'                   => 'nullable|in:Official',
            'position'               => 'nullable|integer|min:0|max:100000',
            'mobile'                 => ['nullable', $mobile('mobile'), $others('mobile')],
            'email'                  => ['nullable', 'email', 'max:150', $others('email')],
            'address'                => 'nullable|string|max:255',
            'city'                   => 'nullable|string|max:100',
            'emergency_contact'      => ['nullable', $mobile('emergency_contact'), 'required_with:emergency_contact_name'],
            'emergency_contact_name' => 'nullable|string|max:100|required_with:emergency_contact',
            'father'                 => 'nullable|string|max:100',
            'mother'                 => 'nullable|string|max:100',
            'dob'                    => 'nullable|date|before:' . now()->subYears(15)->toDateString() . '|after:1920-01-01',
            'nid'                    => ['nullable', 'regex:/^(\d{10}|\d{13}|\d{17})$/', $others('nid')],
            'education'              => 'nullable|string|max:2000',
            'salary_allow'           => 'required|in:Yes,No',
            'salary_amount'          => 'nullable|numeric|min:0|max:99999999|required_if:salary_allow,Yes',
            'pf_allow'               => 'required|in:Yes,No',
            'pf_amount'              => 'nullable|numeric|min:0|max:99999999',
            'opening_pf_amount'      => 'nullable|numeric|min:0|max:99999999',
            'attachment'             => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
            'password'               => ['nullable', 'string', 'max:100', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
        ], [
            'emp_id.regex'    => 'The employee ID may use letters, numbers, dash, underscore and slash only.',
            'mobile.regex'    => 'Enter a valid mobile number, for example 01712345678.',
            'emergency_contact.regex' => 'Enter a valid emergency mobile number, for example 01712345678.',
            'nid.regex'       => 'The NID number must have 10, 13 or 17 digits.',
            'dob.before'      => 'The employee must be at least 15 years old.',
            'salary_amount.required_if' => 'Enter the salary amount, or set Salary Allow to No.',
        ], [
            'emp_id' => 'employee ID', 'department_id' => 'department', 'designation_id' => 'designation', 'branch_id' => 'branch', 'cost_center_id' => 'budget department (cost center)', 'joindate' => 'join date', 'dob' => 'date of birth',
            'emergency_contact' => 'emergency contact number', 'emergency_contact_name' => 'emergency contact name', 'nid' => 'NID number',
        ]);

        if (!empty($data['dob']) && !empty($data['joindate']) && $data['joindate'] <= $data['dob']) {
            throw \Illuminate\Validation\ValidationException::withMessages(['joindate' => 'The join date must be after the date of birth.']);
        }

        unset($data['attachment']);

        $data = $this->placeFields($data);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);   // otherwise hashed by the model
        }

        return $data;
    }

    /**
     * Designation from the list (it fills the title when that is blank, and must belong to the chosen department
     * when it is tied to one), and the cost center the employee's pay and costs go to in the budget: it comes
     * from the department when not chosen, must sit in the chosen branch, and gives the branch when none is chosen.
     */
    private function placeFields(array $data): array
    {
        $db = \Illuminate\Support\Facades\DB::connection();
        $fail = fn (string $field, string $message) => throw \Illuminate\Validation\ValidationException::withMessages([$field => $message]);

        if (! empty($data['designation_id'])) {
            $d = $db->table('designations')->where('id', $data['designation_id'])->first();
            if ($d->department_id && ! empty($data['department_id']) && (int) $d->department_id !== (int) $data['department_id']) {
                $fail('designation_id', __('The designation :d belongs to the :p department, not the one chosen.', ['d' => $d->name, 'p' => $db->table('departments')->where('id', $d->department_id)->value('name')]));
            }
            if (blank($data['designation'] ?? null)) {
                $data['designation'] = $d->name;
            }
        }

        if (empty($data['cost_center_id']) && ! empty($data['department_id'])) {
            $dept = $db->table('departments')->where('id', $data['department_id'])->first();
            $cc = $db->table('cost_centers')->whereNull('deleted_at')->where('status', 'Active')
                ->where(fn ($q) => $q->where('id', (int) $dept?->cost_center_id)->orWhere('department_id', $data['department_id']))
                ->orderByRaw('id = ? DESC', [(int) $dept?->cost_center_id])->first();
            // Taken from the department only when it fits the branch chosen.
            if ($cc && (empty($data['branch_id']) || ! $cc->branch_id || (int) $cc->branch_id === (int) $data['branch_id'])) {
                $data['cost_center_id'] = $cc->id;
            }
        }

        if (! empty($data['cost_center_id'])) {
            $cc = $db->table('cost_centers')->where('id', $data['cost_center_id'])->first();
            if (empty($data['branch_id'])) {
                $data['branch_id'] = $cc->branch_id;
            } elseif ($cc->branch_id && (int) $cc->branch_id !== (int) $data['branch_id']) {
                $fail('cost_center_id', __('The cost center :c is in the :b branch. Pick one in the branch chosen, or change the branch.', ['c' => $cc->code . ' ' . $cc->name, 'b' => $db->table('branches')->where('id', $cc->branch_id)->value('name')]));
            }
        }

        foreach (['designation_id', 'branch_id', 'cost_center_id'] as $f) {
            $data[$f] = empty($data[$f]) ? null : (int) $data[$f];
        }

        return $data;
    }

    /** "01712-345 678" and "01712345678" are the same number. */
    private function digits($value): ?string
    {
        return filled($value) ? preg_replace('/[\s\-()]+/', '', (string) $value) : null;
    }

    private function saveAttachment(Employee $employee, Request $request): void
    {
        if (!$request->hasFile('attachment')) {
            return;
        }

        $file = $request->file('attachment');
        // SEC-11: outside public/, so nobody can fetch it without signing in; it is served by
        // attachment() below. Unguessable name, and the extension comes from the file's content.
        $name = bin2hex(random_bytes(16)) . '.' . ($file->guessExtension() ?: 'bin');
        \Illuminate\Support\Facades\Storage::disk('local')->putFileAs(self::DOCUMENT_DIR, $file, $name);

        $old = $employee->attachment;
        $employee->forceFill(['attachment' => self::DOCUMENT_DIR . '/' . $name])->save();

        // the file it replaces, wherever it was kept
        if ($old) {
            $this->removeDocument($old);
        }
    }

    public const DOCUMENT_DIR = 'employees/documents';

    private function removeDocument(string $stored): void
    {
        if (str_starts_with($stored, self::DOCUMENT_DIR . '/')) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($stored);
        } elseif (str_starts_with($stored, 'uploads/employees/documents/')) {
            @unlink(public_path($stored));   // kept in public/ before SEC-11
        }
    }

    /** The CV, for someone permitted to see employees. Never a public URL. */
    public function attachment(Employee $employee)
    {
        $stored = (string) $employee->attachment;
        abort_if($stored === '' || str_contains($stored, '..'), 404);

        if (str_starts_with($stored, self::DOCUMENT_DIR . '/')) {
            $disk = \Illuminate\Support\Facades\Storage::disk('local');
            abort_unless($disk->exists($stored), 404);

            return response()->file($disk->path($stored), ['X-Content-Type-Options' => 'nosniff']);
        }

        // a file saved before SEC-11 and still in public/uploads/employees/documents
        $legacy = realpath(public_path($stored));
        $base   = realpath(public_path('uploads/employees/documents'));
        abort_unless(str_starts_with($stored, 'uploads/employees/documents/') && $legacy && $base && str_starts_with($legacy, $base . DIRECTORY_SEPARATOR) && is_file($legacy), 404);

        return response()->file($legacy, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function destroy(Employee $employee)
    {
        $employee->delete();
        $notify[] = ['success', "Employee deleted successfully"];
        return back()->withNotify($notify);
    }
}
