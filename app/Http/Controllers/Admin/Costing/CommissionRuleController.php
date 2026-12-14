<?php

namespace App\Http\Controllers\Admin\Costing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Costing\CommissionRuleRequest;
use App\Models\Costing\CommissionRule;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Commission Rules — made by `php artisan erp:make-crud commission_rules --module=Costing`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CommissionRuleController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Commission Agreement' => 'commissionAgreement.code',
            'Scope' => 'scope',
            'Applies To' => 'scope_id',
            'Basis' => 'basis',
            'Rate' => 'rate',
            'From Qty' => 'min_qty',
            'Priority' => 'priority',
        ];
    }

    public function index(Request $request)
    {
        $query = CommissionRule::query()
            ->with(['commissionAgreement'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Commission Rule List')) {
            return $file;
        }

        $data['commissionrules'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.costing.commissionrules.inc.table', $data)) {
            return $response;
        }

        $data['total'] = CommissionRule::count();

        return view('admin.costing.commissionrules.view', $data);
    }

    public function create()
    {
        return view('admin.costing.commissionrules.create', $this->lookups());
    }

    public function store(CommissionRuleRequest $request)
    {
        CommissionRule::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Commission Rule successfully added'];

        return $this->backTo('admin.commissionrule.index')->withNotify($notify);
    }

    public function show(CommissionRule $commissionrule)
    {
        $related = [];

        return view('admin.costing.commissionrules.show', compact('commissionrule', 'related'));
    }

    public function edit(CommissionRule $commissionrule)
    {
        return view('admin.costing.commissionrules.edit', array_merge(compact('commissionrule'), $this->lookups($commissionrule)));
    }

    public function update(CommissionRuleRequest $request, CommissionRule $commissionrule)
    {
        $commissionrule->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Commission Rule successfully updated'];

        return $this->backTo('admin.commissionrule.index')->withNotify($notify);
    }

    public function destroy(CommissionRule $commissionrule)
    {
        try {
            $commissionrule->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Commission Rule is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Commission Rule deleted successfully'];

        return $this->backTo('admin.commissionrule.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?CommissionRule $item = null): array
    {
        return [
            'commissionAgreementOptions' => DB::table('commission_agreements')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->commission_agreement_id))
                ->orderBy('code')->get(['id', 'code'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->code]),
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
