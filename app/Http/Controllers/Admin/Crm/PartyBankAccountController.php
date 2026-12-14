<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Crm\PartyBankAccountRequest;
use App\Models\Crm\PartyBankAccount;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Party Bank Accounts — made by `php artisan erp:make-crud party_bank_accounts --module=Crm`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class PartyBankAccountController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Party' => 'user.code',
            'Bank Name' => 'bank_name',
            'Branch Name' => 'branch_name',
            'Account Name' => 'account_name',
            'Account No.' => 'account_no',
            'SWIFT' => 'swift',
            'Currency' => 'currency.code',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = PartyBankAccount::query()
            ->with(['entryuser:id,name', 'user', 'currency'])
            ->latest();

        $this->applySearch($request, $query, ['bank_name', 'branch_name', 'account_name', 'account_no', 'swift']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Party Bank Account List')) {
            return $file;
        }

        $data['partybankaccounts'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.crm.partybankaccounts.inc.table', $data)) {
            return $response;
        }

        $data['total'] = PartyBankAccount::count();

        return view('admin.crm.partybankaccounts.view', $data);
    }

    public function create()
    {
        return view('admin.crm.partybankaccounts.create', $this->lookups());
    }

    public function store(PartyBankAccountRequest $request)
    {
        PartyBankAccount::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Party Bank Account successfully added'];

        return $this->backTo('admin.partybankaccount.index')->withNotify($notify);
    }

    public function show(PartyBankAccount $partybankaccount)
    {
        $related = [];

        return view('admin.crm.partybankaccounts.show', compact('partybankaccount', 'related'));
    }

    public function edit(PartyBankAccount $partybankaccount)
    {
        return view('admin.crm.partybankaccounts.edit', array_merge(compact('partybankaccount'), $this->lookups($partybankaccount)));
    }

    public function update(PartyBankAccountRequest $request, PartyBankAccount $partybankaccount)
    {
        $partybankaccount->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Party Bank Account successfully updated'];

        return $this->backTo('admin.partybankaccount.index')->withNotify($notify);
    }

    public function destroy(PartyBankAccount $partybankaccount)
    {
        try {
            $partybankaccount->update(['deleted_id' => auth('admin')->id()]);
            $partybankaccount->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Party Bank Account is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Party Bank Account deleted successfully'];

        return $this->backTo('admin.partybankaccount.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?PartyBankAccount $item = null): array
    {
        return [
            'userOptions' => DB::table('users')
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->user_id))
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
