<?php

namespace App\Http\Controllers\Admin\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Dashboard\KpiTargetRequest;
use App\Models\Dashboard\KpiTarget;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Kpi Targets — made by `php artisan erp:make-crud kpi_targets --module=Dashboard`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class KpiTargetController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'KPI' => 'kpi_code',
            'Branch (blank: whole company)' => 'branch.code',
            'Period' => 'period',
            'Target' => 'target',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = KpiTarget::query()
            ->with(['entryuser:id,name', 'branch'])
            ->latest();

        $this->applySearch($request, $query, ['period']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Kpi Target List')) {
            return $file;
        }

        $data['kpitargets'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.dashboard.kpitargets.inc.table', $data)) {
            return $response;
        }

        $data['total'] = KpiTarget::count();

        return view('admin.dashboard.kpitargets.view', $data);
    }

    public function create()
    {
        return view('admin.dashboard.kpitargets.create', $this->lookups());
    }

    public function store(KpiTargetRequest $request)
    {
        KpiTarget::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Kpi Target successfully added'];

        return $this->backTo('admin.kpitarget.index')->withNotify($notify);
    }

    public function show(KpiTarget $kpitarget)
    {
        $related = [];

        return view('admin.dashboard.kpitargets.show', compact('kpitarget', 'related'));
    }

    public function edit(KpiTarget $kpitarget)
    {
        return view('admin.dashboard.kpitargets.edit', array_merge(compact('kpitarget'), $this->lookups($kpitarget)));
    }

    public function update(KpiTargetRequest $request, KpiTarget $kpitarget)
    {
        $kpitarget->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Kpi Target successfully updated'];

        return $this->backTo('admin.kpitarget.index')->withNotify($notify);
    }

    public function destroy(KpiTarget $kpitarget)
    {
        try {
            $kpitarget->update(['deleted_id' => auth('admin')->id()]);
            $kpitarget->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Kpi Target is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Kpi Target deleted successfully'];

        return $this->backTo('admin.kpitarget.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?KpiTarget $item = null): array
    {
        return [
            'branchOptions' => DB::table('branches')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->branch_id))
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
