<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HR\ApplicantRequest;
use App\Models\HR\Applicant;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Applicants — made by `php artisan erp:make-crud applicants --module=HR`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class ApplicantController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Job Post' => 'jobPost.code',
            'Applied On' => 'applied_on',
            'Name' => 'name',
            'Email' => 'email',
            'Mobile' => 'phone',
            'Came Through' => 'source',
            'Current Company' => 'current_company',
            'Experience (years)' => 'experience_years',
            'Expected Salary (BDT/month)' => 'expected_salary',
            'Stage' => 'stage',
            'Interview At' => 'interview_at',
            'Interview Score (%)' => 'interview_score',
            'Salary Offered (BDT/month)' => 'offered_salary',
            'Joining On' => 'joining_on',
            'Why Not Taken' => 'rejection_reason',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Applicant::query()
            ->with(['entryuser:id,name', 'jobPost'])
            ->latest();

        $this->applySearch($request, $query, ['name', 'email', 'phone', 'current_company', 'rejection_reason']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Applicant List')) {
            return $file;
        }

        $data['applicants'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.applicants.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Applicant::count();

        return view('admin.hr.applicants.view', $data);
    }

    public function create()
    {
        return view('admin.hr.applicants.create', $this->lookups());
    }

    public function store(ApplicantRequest $request)
    {
        Applicant::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Applicant successfully added'];

        return $this->backTo('admin.applicant.index')->withNotify($notify);
    }

    public function show(Applicant $applicant)
    {
        $related = [];

        return view('admin.hr.applicants.show', compact('applicant', 'related'));
    }

    public function edit(Applicant $applicant)
    {
        return view('admin.hr.applicants.edit', array_merge(compact('applicant'), $this->lookups($applicant)));
    }

    public function update(ApplicantRequest $request, Applicant $applicant)
    {
        $applicant->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Applicant successfully updated'];

        return $this->backTo('admin.applicant.index')->withNotify($notify);
    }

    public function destroy(Applicant $applicant)
    {
        try {
            $applicant->update(['deleted_id' => auth('admin')->id()]);
            $applicant->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Applicant is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Applicant deleted successfully'];

        return $this->backTo('admin.applicant.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Applicant $item = null): array
    {
        return [
            'jobPostOptions' => DB::table('job_posts')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->job_post_id))
                ->orderBy('code')->get(['id', 'code', 'title'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->title])->filter()->implode(' - ')]),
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
