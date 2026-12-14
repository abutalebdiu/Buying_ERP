<?php

namespace App\Http\Controllers\Admin\Sourcing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sourcing\ComplianceAuditRequest;
use App\Models\Sourcing\ComplianceAudit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Compliance Audits — made by `php artisan erp:make-crud compliance_audits --module=Sourcing`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class ComplianceAuditController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Factory' => 'factory.code',
            'Audit' => 'audit_type',
            'Audit Firm' => 'auditor',
            'Audited On' => 'audited_on',
            'Result' => 'result',
            'Valid Until' => 'valid_until',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ComplianceAudit::query()
            ->with(['entryuser:id,name', 'factory'])
            ->latest();

        $this->applySearch($request, $query, ['auditor']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Compliance Audit List')) {
            return $file;
        }

        $data['complianceaudits'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sourcing.complianceaudits.inc.table', $data)) {
            return $response;
        }

        $data['total'] = ComplianceAudit::count();

        return view('admin.sourcing.complianceaudits.view', $data);
    }

    public function create()
    {
        return view('admin.sourcing.complianceaudits.create', $this->lookups());
    }

    public function store(ComplianceAuditRequest $request)
    {
        ComplianceAudit::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Compliance Audit successfully added'];

        return $this->backTo('admin.complianceaudit.index')->withNotify($notify);
    }

    public function show(ComplianceAudit $complianceaudit)
    {
        $related = [];

        return view('admin.sourcing.complianceaudits.show', compact('complianceaudit', 'related'));
    }

    public function edit(ComplianceAudit $complianceaudit)
    {
        return view('admin.sourcing.complianceaudits.edit', array_merge(compact('complianceaudit'), $this->lookups($complianceaudit)));
    }

    public function update(ComplianceAuditRequest $request, ComplianceAudit $complianceaudit)
    {
        $complianceaudit->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Compliance Audit successfully updated'];

        return $this->backTo('admin.complianceaudit.index')->withNotify($notify);
    }

    public function destroy(ComplianceAudit $complianceaudit)
    {
        try {
            $complianceaudit->update(['deleted_id' => auth('admin')->id()]);
            $complianceaudit->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Compliance Audit is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Compliance Audit deleted successfully'];

        return $this->backTo('admin.complianceaudit.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?ComplianceAudit $item = null): array
    {
        return [
            'factoryOptions' => DB::table('users')
                ->whereIn('type', ['factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->factory_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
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
