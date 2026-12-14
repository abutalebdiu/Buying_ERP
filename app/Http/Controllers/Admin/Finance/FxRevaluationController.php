<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\FxRevaluationRequest;
use App\Models\Finance\FxRevaluation;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * FX Revaluations — made by `php artisan erp:make-crud fx_revaluations --module=Finance`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class FxRevaluationController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Revalue On (month end)' => 'revalued_on',
            'Currency' => 'currency.code',
            'Closing Rate to BDT' => 'rate',
            'Ledger' => 'ledgerAccount.code',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = FxRevaluation::query()
            ->with(['entryuser:id,name', 'currency', 'ledgerAccount'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'FX Revaluation List')) {
            return $file;
        }

        $data['fxrevaluations'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.finance.fxrevaluations.inc.table', $data)) {
            return $response;
        }

        $data['total'] = FxRevaluation::count();

        return view('admin.finance.fxrevaluations.view', $data);
    }

    public function create()
    {
        return view('admin.finance.fxrevaluations.create', $this->lookups());
    }

    public function store(FxRevaluationRequest $request)
    {
        FxRevaluation::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'FX Revaluation successfully added'];

        return $this->backTo('admin.fxrevaluation.index')->withNotify($notify);
    }

    public function show(FxRevaluation $fxrevaluation)
    {
        $related = [];

        return view('admin.finance.fxrevaluations.show', compact('fxrevaluation', 'related'));
    }

    public function edit(FxRevaluation $fxrevaluation)
    {
        return view('admin.finance.fxrevaluations.edit', array_merge(compact('fxrevaluation'), $this->lookups($fxrevaluation)));
    }

    public function update(FxRevaluationRequest $request, FxRevaluation $fxrevaluation)
    {
        $fxrevaluation->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'FX Revaluation successfully updated'];

        return $this->backTo('admin.fxrevaluation.index')->withNotify($notify);
    }

    public function destroy(FxRevaluation $fxrevaluation)
    {
        try {
            $fxrevaluation->update(['deleted_id' => auth('admin')->id()]);
            $fxrevaluation->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This FX Revaluation is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'FX Revaluation deleted successfully'];

        return $this->backTo('admin.fxrevaluation.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?FxRevaluation $item = null): array
    {
        return [
            'currencyOptions' => DB::table('currencies')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->currency_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'ledgerAccountOptions' => DB::table('ledger_accounts')
                ->whereIn('is_group', [0])
                ->whereIn('type', ['Asset', 'Liability'])
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->ledger_account_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, \' \', name)) as label')])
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
