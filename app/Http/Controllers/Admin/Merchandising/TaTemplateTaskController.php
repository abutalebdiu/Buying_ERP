<?php

namespace App\Http\Controllers\Admin\Merchandising;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Merchandising\TaTemplateTaskRequest;
use App\Models\Merchandising\TaTemplateTask;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * T&A Template Tasks — made by `php artisan erp:make-crud ta_template_tasks --module=Merchandising`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class TaTemplateTaskController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'T&A Template' => 'ta_template_id',
            'Name' => 'name',
            'Counted From' => 'base',
            'Days (+ after, - before)' => 'offset_days',
            'Role' => 'role.name',
            'Sort' => 'sort',
        ];
    }

    public function index(Request $request)
    {
        $query = TaTemplateTask::query()
            ->with(['role'])
            ->latest();

        $this->applySearch($request, $query, ['name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'T&A Template Task List')) {
            return $file;
        }

        $data['tatemplatetasks'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.merchandising.tatemplatetasks.inc.table', $data)) {
            return $response;
        }

        $data['total'] = TaTemplateTask::count();

        return view('admin.merchandising.tatemplatetasks.view', $data);
    }

    public function create()
    {
        return view('admin.merchandising.tatemplatetasks.create', $this->lookups());
    }

    public function store(TaTemplateTaskRequest $request)
    {
        TaTemplateTask::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'T&A Template Task successfully added'];

        return $this->backTo('admin.tatemplatetask.index')->withNotify($notify);
    }

    public function show(TaTemplateTask $tatemplatetask)
    {
        $related = [];

        return view('admin.merchandising.tatemplatetasks.show', compact('tatemplatetask', 'related'));
    }

    public function edit(TaTemplateTask $tatemplatetask)
    {
        return view('admin.merchandising.tatemplatetasks.edit', array_merge(compact('tatemplatetask'), $this->lookups($tatemplatetask)));
    }

    public function update(TaTemplateTaskRequest $request, TaTemplateTask $tatemplatetask)
    {
        $tatemplatetask->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'T&A Template Task successfully updated'];

        return $this->backTo('admin.tatemplatetask.index')->withNotify($notify);
    }

    public function destroy(TaTemplateTask $tatemplatetask)
    {
        try {
            $tatemplatetask->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This T&A Template Task is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'T&A Template Task deleted successfully'];

        return $this->backTo('admin.tatemplatetask.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?TaTemplateTask $item = null): array
    {
        return [
            'taTemplateOptions' => DB::table('ta_templates')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->ta_template_id))
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
            'roleOptions' => DB::table('roles')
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
