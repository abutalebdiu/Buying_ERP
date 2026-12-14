<?php

namespace App\Http\Controllers\Admin\Costing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Costing\CommissionAgreementRequest;
use App\Models\Costing\CommissionAgreement;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Commission Agreements — made by `php artisan erp:make-crud commission_agreements --module=Costing`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CommissionAgreementController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Buyer' => 'buyer.code',
            'Factory' => 'factory.code',
            'Payer' => 'payer',
            'Money Path' => 'money_path',
            'Commission Basis' => 'basis',
            'Commission Rate' => 'rate',
            'Currency' => 'currency.code',
            'Valid From' => 'valid_from',
            'Valid To' => 'valid_to',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = CommissionAgreement::query()
            ->with(['entryuser:id,name', 'buyer', 'factory', 'currency'])
            ->latest();

        $this->applySearch($request, $query, ['code']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Commission Agreement List')) {
            return $file;
        }

        $data['commissionagreements'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.costing.commissionagreements.inc.table', $data)) {
            return $response;
        }

        $data['total'] = CommissionAgreement::count();

        return view('admin.costing.commissionagreements.view', $data);
    }

    public function create()
    {
        return view('admin.costing.commissionagreements.create', $this->lookups());
    }

    public function store(CommissionAgreementRequest $request)
    {
        CommissionAgreement::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Commission Agreement successfully added'];

        return $this->backTo('admin.commissionagreement.index')->withNotify($notify);
    }

    public function show(CommissionAgreement $commissionagreement)
    {
        $related = [
            'commission_rules' => \App\Models\Costing\CommissionRule::query()->where('commission_agreement_id', $commissionagreement->id)->latest('id')->get(),
        ];

        return view('admin.costing.commissionagreements.show', compact('commissionagreement', 'related'));
    }

    public function edit(CommissionAgreement $commissionagreement)
    {
        return view('admin.costing.commissionagreements.edit', array_merge(compact('commissionagreement'), $this->lookups($commissionagreement)));
    }

    public function update(CommissionAgreementRequest $request, CommissionAgreement $commissionagreement)
    {
        $commissionagreement->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Commission Agreement successfully updated'];

        return $this->backTo('admin.commissionagreement.index')->withNotify($notify);
    }

    public function destroy(CommissionAgreement $commissionagreement)
    {
        try {
            $commissionagreement->update(['deleted_id' => auth('admin')->id()]);
            $commissionagreement->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Commission Agreement is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Commission Agreement deleted successfully'];

        return $this->backTo('admin.commissionagreement.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?CommissionAgreement $item = null): array
    {
        return [
            'buyerOptions' => DB::table('users')
                ->whereIn('type', ['buyer', 'customer'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->buyer_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'factoryOptions' => DB::table('users')
                ->whereIn('type', ['factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->factory_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'currencyOptions' => DB::table('currencies')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->currency_id))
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
