<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HR\JobPostRequest;
use App\Models\HR\JobPost;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Job Posts — made by `php artisan erp:make-crud job_posts --module=HR`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class JobPostController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Job Title' => 'title',
            'Department' => 'department.name',
            'Designation' => 'designation.name',
            'Employment Type' => 'employment_type',
            'Work Place' => 'location',
            'Vacancies' => 'vacancies',
            'Opens On' => 'opens_on',
            'Closes On' => 'closes_on',
            'Salary From (BDT/month)' => 'salary_from',
            'Salary To (BDT/month)' => 'salary_to',
            'Job Description' => 'description',
            'Stage' => 'stage',
            'Why Closed' => 'closed_reason',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = JobPost::query()
            ->with(['entryuser:id,name', 'department', 'designation'])
            ->latest();

        $this->applySearch($request, $query, ['title', 'location', 'closed_reason']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Job Post List')) {
            return $file;
        }

        $data['jobposts'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.jobposts.inc.table', $data)) {
            return $response;
        }

        $data['total'] = JobPost::count();

        return view('admin.hr.jobposts.view', $data);
    }

    public function create()
    {
        return view('admin.hr.jobposts.create', $this->lookups());
    }

    public function store(JobPostRequest $request)
    {
        JobPost::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Job Post successfully added'];

        return $this->backTo('admin.jobpost.index')->withNotify($notify);
    }

    public function show(JobPost $jobpost)
    {
        $related = [];

        return view('admin.hr.jobposts.show', compact('jobpost', 'related'));
    }

    public function edit(JobPost $jobpost)
    {
        return view('admin.hr.jobposts.edit', array_merge(compact('jobpost'), $this->lookups($jobpost)));
    }

    public function update(JobPostRequest $request, JobPost $jobpost)
    {
        $jobpost->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Job Post successfully updated'];

        return $this->backTo('admin.jobpost.index')->withNotify($notify);
    }

    public function destroy(JobPost $jobpost)
    {
        try {
            $jobpost->update(['deleted_id' => auth('admin')->id()]);
            $jobpost->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Job Post is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Job Post deleted successfully'];

        return $this->backTo('admin.jobpost.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?JobPost $item = null): array
    {
        return [
            'departmentOptions' => DB::table('departments')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->department_id))
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
            'designationOptions' => DB::table('designations')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->designation_id))
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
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
