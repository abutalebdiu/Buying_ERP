<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Crm\OpportunityRequest;
use App\Models\Crm\Opportunity;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Opportunities — made by `php artisan erp:make-crud opportunities --module=Crm`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class OpportunityController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Buyer' => 'buyer.code',
            'Title' => 'title',
            'Stage' => 'stage',
            'Expected Value' => 'expected_value',
            'Currency' => 'currency.code',
            'Exchange Rate' => 'exchange_rate',
            'Expected Close' => 'expected_close',
            'Owner' => 'owner.name',
            'Source' => 'source',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Opportunity::query()
            ->with(['entryuser:id,name', 'buyer', 'currency', 'owner'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'title']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Opportunity List')) {
            return $file;
        }

        $data['opportunities'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.crm.opportunities.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Opportunity::count();

        return view('admin.crm.opportunities.view', $data);
    }

    public function create()
    {
        return view('admin.crm.opportunities.create', $this->lookups());
    }

    public function store(OpportunityRequest $request)
    {
        Opportunity::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active', 'base_amount' => round((float) $request->input('expected_value', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Opportunity successfully added'];

        return $this->backTo('admin.opportunity.index')->withNotify($notify);
    }

    public function show(Opportunity $opportunity)
    {
        $related = [];

        return view('admin.crm.opportunities.show', compact('opportunity', 'related'));
    }

    public function edit(Opportunity $opportunity)
    {
        return view('admin.crm.opportunities.edit', array_merge(compact('opportunity'), $this->lookups($opportunity)));
    }

    public function update(OpportunityRequest $request, Opportunity $opportunity)
    {
        $opportunity->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id(), 'base_amount' => round((float) $request->input('expected_value', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Opportunity successfully updated'];

        return $this->backTo('admin.opportunity.index')->withNotify($notify);
    }

    public function destroy(Opportunity $opportunity)
    {
        try {
            $opportunity->update(['deleted_id' => auth('admin')->id()]);
            $opportunity->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Opportunity is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Opportunity deleted successfully'];

        return $this->backTo('admin.opportunity.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Opportunity $item = null): array
    {
        return [
            'buyerOptions' => DB::table('users')
                ->whereIn('type', ['buyer', 'customer'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->buyer_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'currencyOptions' => DB::table('currencies')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->currency_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'ownerOptions' => DB::table('employees')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->owner_id))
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
