<?php

namespace App\Http\Controllers\Admin\Claim;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Claim\CreditDebitNoteRequest;
use App\Models\Claim\CreditDebitNote;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Credit & Debit Notes — made by `php artisan erp:make-crud credit_debit_notes --module=Claim`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CreditDebitNoteController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Note' => 'note_type',
            'To Party' => 'party.code',
            'Issue Date' => 'issued_on',
            'Buyer Claim' => 'buyerClaim.code',
            'Commission Invoice' => 'commissionInvoice.code',
            'Factory Payable' => 'factoryPayable.code',
            'Currency (blank: from the record)' => 'currency.code',
            'Rate to BDT' => 'exchange_rate',
            'Amount' => 'amount',
            'Reason' => 'reason',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = CreditDebitNote::query()
            ->with(['entryuser:id,name', 'party', 'buyerClaim', 'commissionInvoice', 'factoryPayable', 'currency'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Credit / Debit Note List')) {
            return $file;
        }

        $data['creditdebitnotes'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.claim.creditdebitnotes.inc.table', $data)) {
            return $response;
        }

        $data['total'] = CreditDebitNote::count();

        return view('admin.claim.creditdebitnotes.view', $data);
    }

    public function create()
    {
        return view('admin.claim.creditdebitnotes.create', $this->lookups());
    }

    public function store(CreditDebitNoteRequest $request)
    {
        CreditDebitNote::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Credit / Debit Note successfully added'];

        return $this->backTo('admin.creditdebitnote.index')->withNotify($notify);
    }

    public function show(CreditDebitNote $creditdebitnote)
    {
        $related = [];

        return view('admin.claim.creditdebitnotes.show', compact('creditdebitnote', 'related'));
    }

    public function edit(CreditDebitNote $creditdebitnote)
    {
        return view('admin.claim.creditdebitnotes.edit', array_merge(compact('creditdebitnote'), $this->lookups($creditdebitnote)));
    }

    public function update(CreditDebitNoteRequest $request, CreditDebitNote $creditdebitnote)
    {
        $creditdebitnote->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Credit / Debit Note successfully updated'];

        return $this->backTo('admin.creditdebitnote.index')->withNotify($notify);
    }

    public function destroy(CreditDebitNote $creditdebitnote)
    {
        try {
            $creditdebitnote->update(['deleted_id' => auth('admin')->id()]);
            $creditdebitnote->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Credit / Debit Note is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Credit / Debit Note deleted successfully'];

        return $this->backTo('admin.creditdebitnote.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?CreditDebitNote $item = null): array
    {
        return [
            'partyOptions' => DB::table('users')
                ->whereIn('type', ['buyer', 'customer', 'factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->party_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'buyerClaimOptions' => DB::table('buyer_claims')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->buyer_claim_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = buyer_claims.buyer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'commissionInvoiceOptions' => DB::table('commission_invoices')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->commission_invoice_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = commission_invoices.payer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'factoryPayableOptions' => DB::table('factory_payables')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->factory_payable_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(code, \'\'), ifnull(concat(\' - \', (select code from users where users.id = factory_payables.factory_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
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
