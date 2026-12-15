<?php

namespace App\Http\Controllers\Admin\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Dashboard\SavedReportRequest;
use App\Models\Dashboard\SavedReport;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Saved views of report pages (design 7.16): a name for a page and its filters, kept for the person who saved it,
 * or shared with everyone. Made by `php artisan erp:make-crud saved_reports --module=Dashboard`, then changed:
 * a view is saved from the page itself ("Save this view"), opened from the list, and only its owner changes it.
 */
class SavedReportController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'View Name' => 'name',
            'Shared with Everyone' => 'is_shared',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $me = (int) auth('admin')->id();
        $query = SavedReport::query()
            ->with(['entryuser:id,name', 'admin:id,name'])
            ->when($me !== 1, fn ($q) => $q->where(fn ($w) => $w->where('admin_id', $me)->orWhere('is_shared', 1)))
            ->when(isset(\App\Support\Board::VIEWS[(string) $request->input('page_code')]), fn ($q) => $q->where('report_code', $request->input('page_code')))
            ->latest();

        $this->applySearch($request, $query, ['name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Saved Report List')) {
            return $file;
        }

        $data['savedreports'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.dashboard.savedreports.inc.table', $data)) {
            return $response;
        }

        $data['total'] = (clone $query)->count();

        return view('admin.dashboard.savedreports.view', $data);
    }

    /** "Save this view" on a report page: the page and its filters (only the known filter keys) under a name. */
    public function store(SavedReportRequest $request)
    {
        $code = (string) $request->input('report_code');
        if (! isset(\App\Support\Board::VIEWS[$code])) {
            return back()->withNotify([['error', __('This page cannot be saved as a view.')]]);
        }
        parse_str(ltrim((string) $request->input('query'), '?'), $query);
        $filters = array_filter(array_intersect_key($query, array_flip(\App\Support\Board::VIEW_KEYS)),
            fn ($v) => is_scalar($v) && $v !== '' && mb_strlen((string) $v) <= 100);

        $view = SavedReport::create([
            'name' => trim($request->validated('name')), 'report_code' => $code, 'filters' => json_encode($filters),
            'is_shared' => $request->boolean('is_shared') ? 1 : 0, 'admin_id' => auth('admin')->id(),
            'entry_id' => auth('admin')->id(), 'status' => 'Active',
        ]);

        return redirect()->to($this->url($view))->withNotify([['success', __('View ":n" saved. Find it under Saved Views on this page.', ['n' => $view->name])]]);
    }

    /** Opens the page of a saved view with its filters. */
    public function open(SavedReport $savedreport)
    {
        $this->mayOpen($savedreport);

        return redirect()->to($this->url($savedreport));
    }

    public function url(SavedReport $view): string
    {
        $route = 'admin.' . $view->report_code;
        $filters = json_decode((string) $view->filters, true) ?: [];

        return \Illuminate\Support\Facades\Route::has($route) ? route($route, $filters) : route('admin.savedview.index');
    }

    private function mayOpen(SavedReport $v): void
    {
        $me = (int) auth('admin')->id();
        abort_unless($me === 1 || (int) $v->admin_id === $me || $v->is_shared, 404);
    }

    private function mayChange(SavedReport $v): void
    {
        $me = (int) auth('admin')->id();
        abort_unless($me === 1 || (int) $v->admin_id === $me, 403, __('Only the person who saved this view can change it.'));
    }

    public function show(SavedReport $savedreport)
    {
        $this->mayOpen($savedreport);
        $related = [];

        return view('admin.dashboard.savedreports.show', compact('savedreport', 'related'));
    }

    public function edit(SavedReport $savedreport)
    {
        $this->mayChange($savedreport);
        return view('admin.dashboard.savedreports.edit', array_merge(compact('savedreport'), $this->lookups($savedreport)));
    }

    public function update(SavedReportRequest $request, SavedReport $savedreport)
    {
        $this->mayChange($savedreport);
        $savedreport->update(['name' => trim($request->validated('name')), 'is_shared' => $request->boolean('is_shared') ? 1 : 0,
            'status' => $request->validated('status') ?? $savedreport->status, 'edit_id' => auth('admin')->id()]);

        $notify[] = ['success', 'Saved Report successfully updated'];

        return $this->backTo('admin.savedview.index')->withNotify($notify);
    }

    public function destroy(SavedReport $savedreport)
    {
        $this->mayChange($savedreport);
        try {
            $savedreport->update(['deleted_id' => auth('admin')->id()]);
            $savedreport->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Saved Report is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Saved Report deleted successfully'];

        return $this->backTo('admin.savedview.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?SavedReport $item = null): array
    {
        return [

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
