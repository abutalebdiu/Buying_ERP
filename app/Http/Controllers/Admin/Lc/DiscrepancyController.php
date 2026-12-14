<?php

namespace App\Http\Controllers\Admin\Lc;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Lc\DiscrepancyRequest;
use App\Models\Lc\Discrepancy;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Discrepancies — made by `php artisan erp:make-crud discrepancies --module=Lc`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class DiscrepancyController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Documents' => 'lcDocumentSubmission.code',
            'Discrepancy' => 'kind',
            'Details' => 'description',
            'Discrepancy Fee' => 'fee',
            'Settled On' => 'resolved_on',
        ];
    }

    public function index(Request $request)
    {
        $query = Discrepancy::query()
            ->with(['lcDocumentSubmission'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Discrepancy List')) {
            return $file;
        }

        $data['discrepancies'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.lc.discrepancies.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Discrepancy::count();

        return view('admin.lc.discrepancies.view', $data);
    }

    public function create()
    {
        return view('admin.lc.discrepancies.create', $this->lookups());
    }

    public function store(DiscrepancyRequest $request)
    {
        Discrepancy::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Discrepancy successfully added'];

        return $this->backTo('admin.discrepancy.index')->withNotify($notify);
    }

    public function show(Discrepancy $discrepancy)
    {
        $related = [];

        return view('admin.lc.discrepancies.show', compact('discrepancy', 'related'));
    }

    public function edit(Discrepancy $discrepancy)
    {
        return view('admin.lc.discrepancies.edit', array_merge(compact('discrepancy'), $this->lookups($discrepancy)));
    }

    public function update(DiscrepancyRequest $request, Discrepancy $discrepancy)
    {
        $discrepancy->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Discrepancy successfully updated'];

        return $this->backTo('admin.discrepancy.index')->withNotify($notify);
    }

    public function destroy(Discrepancy $discrepancy)
    {
        try {
            $discrepancy->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Discrepancy is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Discrepancy deleted successfully'];

        return $this->backTo('admin.discrepancy.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Discrepancy $item = null): array
    {
        return [
            'lcDocumentSubmissionOptions' => DB::table('lc_document_submissions')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->lc_document_submission_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select lc_no from lcs where lcs.id = lc_document_submissions.lc_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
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
