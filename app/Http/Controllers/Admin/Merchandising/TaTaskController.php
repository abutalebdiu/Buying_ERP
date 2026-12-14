<?php

namespace App\Http\Controllers\Admin\Merchandising;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Merchandising\TaTaskRequest;
use App\Models\Merchandising\TaTask;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * T&A Tasks — made by `php artisan erp:make-crud ta_tasks --module=Merchandising`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class TaTaskController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Order' => 'order.id',
            'T&A Template Task' => 'taTemplateTask.name',
            'Name' => 'name',
            'Planned On' => 'planned_on',
            'Done On' => 'actual_on',
            'Responsible' => 'responsible.emp_id',
            'Delay Reason' => 'delayReason.code',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = TaTask::query()
            ->with(['entryuser:id,name', 'order', 'taTemplateTask', 'responsible', 'delayReason'])
            ->latest();

        $this->applySearch($request, $query, ['name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'T&A Task List')) {
            return $file;
        }

        $data['tatasks'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.merchandising.tatasks.inc.table', $data)) {
            return $response;
        }

        $data['total'] = TaTask::count();

        return view('admin.merchandising.tatasks.view', $data);
    }

    public function create()
    {
        return view('admin.merchandising.tatasks.create', $this->lookups());
    }

    public function store(TaTaskRequest $request)
    {
        TaTask::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'T&A Task successfully added'];

        return $this->backTo('admin.tatask.index')->withNotify($notify);
    }

    public function show(TaTask $tatask)
    {
        $related = [];

        return view('admin.merchandising.tatasks.show', compact('tatask', 'related'));
    }

    public function edit(TaTask $tatask)
    {
        return view('admin.merchandising.tatasks.edit', array_merge(compact('tatask'), $this->lookups($tatask)));
    }

    public function update(TaTaskRequest $request, TaTask $tatask)
    {
        $tatask->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'T&A Task successfully updated'];

        return $this->backTo('admin.tatask.index')->withNotify($notify);
    }

    public function destroy(TaTask $tatask)
    {
        try {
            $tatask->update(['deleted_id' => auth('admin')->id()]);
            $tatask->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This T&A Task is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'T&A Task deleted successfully'];

        return $this->backTo('admin.tatask.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?TaTask $item = null): array
    {
        return [
            'orderOptions' => DB::table('orders')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(oid, concat(\'Order #\', id)), ifnull(concat(\' - \', (select code from users where users.id = orders.customer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'taTemplateTaskOptions' => DB::table('ta_template_tasks')
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
            'responsibleOptions' => DB::table('employees')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->responsible_id))
                ->orderBy('emp_id')->get(['id', 'emp_id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->emp_id, $r->name])->filter()->implode(' - ')]),
            'delayReasonOptions' => DB::table('delay_reasons')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->delay_reason_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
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
