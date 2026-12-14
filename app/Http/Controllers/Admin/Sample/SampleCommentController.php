<?php

namespace App\Http\Controllers\Admin\Sample;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sample\SampleCommentRequest;
use App\Models\Sample\SampleComment;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Sample Comments — made by `php artisan erp:make-crud sample_comments --module=Sample`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class SampleCommentController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Sample' => 'sample.code',
            'Commented On' => 'commented_on',
            'Comment' => 'comment',
            'Result' => 'result',
        ];
    }

    public function index(Request $request)
    {
        $query = SampleComment::query()
            ->with(['sample'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Sample Comment List')) {
            return $file;
        }

        $data['samplecomments'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sample.samplecomments.inc.table', $data)) {
            return $response;
        }

        $data['total'] = SampleComment::count();

        return view('admin.sample.samplecomments.view', $data);
    }

    public function create()
    {
        return view('admin.sample.samplecomments.create', $this->lookups());
    }

    public function store(SampleCommentRequest $request)
    {
        SampleComment::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Sample Comment successfully added'];

        return $this->backTo('admin.samplecomment.index')->withNotify($notify);
    }

    public function show(SampleComment $samplecomment)
    {
        $related = [];

        return view('admin.sample.samplecomments.show', compact('samplecomment', 'related'));
    }

    public function edit(SampleComment $samplecomment)
    {
        return view('admin.sample.samplecomments.edit', array_merge(compact('samplecomment'), $this->lookups($samplecomment)));
    }

    public function update(SampleCommentRequest $request, SampleComment $samplecomment)
    {
        $samplecomment->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Sample Comment successfully updated'];

        return $this->backTo('admin.samplecomment.index')->withNotify($notify);
    }

    public function destroy(SampleComment $samplecomment)
    {
        try {
            $samplecomment->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Sample Comment is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Sample Comment deleted successfully'];

        return $this->backTo('admin.samplecomment.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?SampleComment $item = null): array
    {
        return [
            'sampleOptions' => DB::table('samples')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->sample_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select style_no from styles where styles.id = samples.style_id)), \'\'))) as label')])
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
