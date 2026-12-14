<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HR\PerformanceReviewRequest;
use App\Models\HR\PerformanceReview;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Performance Reviews — made by `php artisan erp:make-crud performance_reviews --module=HR`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class PerformanceReviewController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Employee' => 'employee.emp_id',
            'Period (2026, 2026-H1, 2026-Q2)' => 'period',
            'Reviewer' => 'reviewer.emp_id',
            'Reviewed On' => 'reviewed_on',
            'Score (%)' => 'score',
            'Overall Comment' => 'comment',
            'Strengths' => 'strengths',
            'To Improve' => 'improvements',
            'Goals for Next Period' => 'goals',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = PerformanceReview::query()
            ->with(['entryuser:id,name', 'employee', 'reviewer'])
            ->latest();

        $this->applySearch($request, $query, ['period']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Performance Review List')) {
            return $file;
        }

        $data['performancereviews'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.performancereviews.inc.table', $data)) {
            return $response;
        }

        $data['total'] = PerformanceReview::count();

        return view('admin.hr.performancereviews.view', $data);
    }

    public function create()
    {
        return view('admin.hr.performancereviews.create', $this->lookups());
    }

    public function store(PerformanceReviewRequest $request)
    {
        PerformanceReview::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Performance Review successfully added'];

        return $this->backTo('admin.performancereview.index')->withNotify($notify);
    }

    public function show(PerformanceReview $performancereview)
    {
        $related = [];

        return view('admin.hr.performancereviews.show', compact('performancereview', 'related'));
    }

    public function edit(PerformanceReview $performancereview)
    {
        return view('admin.hr.performancereviews.edit', array_merge(compact('performancereview'), $this->lookups($performancereview)));
    }

    public function update(PerformanceReviewRequest $request, PerformanceReview $performancereview)
    {
        $performancereview->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Performance Review successfully updated'];

        return $this->backTo('admin.performancereview.index')->withNotify($notify);
    }

    public function destroy(PerformanceReview $performancereview)
    {
        try {
            $performancereview->update(['deleted_id' => auth('admin')->id()]);
            $performancereview->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Performance Review is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Performance Review deleted successfully'];

        return $this->backTo('admin.performancereview.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?PerformanceReview $item = null): array
    {
        return [
            'employeeOptions' => DB::table('employees')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->employee_id))
                ->orderBy('emp_id')->get(['id', 'emp_id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->emp_id, $r->name])->filter()->implode(' - ')]),
            'reviewerOptions' => DB::table('employees')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->reviewer_id))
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
