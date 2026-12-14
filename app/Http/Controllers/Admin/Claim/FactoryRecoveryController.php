<?php

namespace App\Http\Controllers\Admin\Claim;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Claim\FactoryRecoveryRequest;
use App\Models\Claim\FactoryRecovery;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Recoveries from Factory — made by `php artisan erp:make-crud factory_recoveries --module=Claim`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class FactoryRecoveryController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Claim' => 'buyerClaim.code',
            'Factory' => 'factory.code',
            'Recovered' => 'amount',
            'How' => 'method',
            'Recovered On' => 'recovered_on',
            'Paid Into (if paid by bank)' => 'account.title',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = FactoryRecovery::query()
            ->with(['entryuser:id,name', 'buyerClaim', 'factory', 'account'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Recovery from Factory List')) {
            return $file;
        }

        $data['factoryrecoveries'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.claim.factoryrecoveries.inc.table', $data)) {
            return $response;
        }

        $data['total'] = FactoryRecovery::count();

        return view('admin.claim.factoryrecoveries.view', $data);
    }

    public function create()
    {
        return view('admin.claim.factoryrecoveries.create', $this->lookups());
    }

    public function store(FactoryRecoveryRequest $request)
    {
        FactoryRecovery::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Recovery from Factory successfully added'];

        return $this->backTo('admin.factoryrecovery.index')->withNotify($notify);
    }

    public function show(FactoryRecovery $factoryrecovery)
    {
        $related = [];

        return view('admin.claim.factoryrecoveries.show', compact('factoryrecovery', 'related'));
    }

    public function edit(FactoryRecovery $factoryrecovery)
    {
        return view('admin.claim.factoryrecoveries.edit', array_merge(compact('factoryrecovery'), $this->lookups($factoryrecovery)));
    }

    public function update(FactoryRecoveryRequest $request, FactoryRecovery $factoryrecovery)
    {
        $factoryrecovery->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Recovery from Factory successfully updated'];

        return $this->backTo('admin.factoryrecovery.index')->withNotify($notify);
    }

    public function destroy(FactoryRecovery $factoryrecovery)
    {
        try {
            $factoryrecovery->update(['deleted_id' => auth('admin')->id()]);
            $factoryrecovery->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Recovery from Factory is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Recovery from Factory deleted successfully'];

        return $this->backTo('admin.factoryrecovery.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?FactoryRecovery $item = null): array
    {
        return [
            'buyerClaimOptions' => DB::table('buyer_claims')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->buyer_claim_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = buyer_claims.buyer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'factoryOptions' => DB::table('users')
                ->whereIn('type', ['factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->factory_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'accountOptions' => DB::table('accounts')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->account_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(bank_name, title), ifnull(concat(\' - \', account_number), \'\'))) as label')])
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
