<?php

namespace App\Http\Controllers\Admin\Lc;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Lc\LcRequest;
use App\Models\Lc\Lc;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Export LCs — made by `php artisan erp:make-crud lcs --module=Lc`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class LcController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'LC No.' => 'lc_no',
            'LC Kind' => 'kind',
            'Own LC (in our books)' => 'is_own',
            'Buyer (Applicant)' => 'buyer.code',
            'Beneficiary Factory' => 'beneficiary.code',
            'Issuing Bank' => 'issuing_bank',
            'Our Bank Account (Lien)' => 'account.title',
            'Payment' => 'lc_type',
            'Currency' => 'currency.code',
            'Rate to BDT' => 'exchange_rate',
            'LC Amount' => 'amount',
            'Freight in LC Value' => 'freight_amount',
            'Insurance in LC Value' => 'insurance_amount',
            'Commission in LC Value' => 'commission_amount',
            'Tolerance %' => 'tolerance_pct',
            'Issue Date' => 'issued_on',
            'Expiry Date' => 'expires_on',
            'Last Shipment Date' => 'last_ship_on',
            'Presentation Days' => 'presentation_days',
            'Partial Shipment Allowed' => 'partial_allowed',
            'Transhipment Allowed' => 'transship_allowed',
            'Payment Term' => 'paymentTerm.code',
            'Usance Days' => 'usance_days',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Lc::query()
            ->with(['entryuser:id,name', 'buyer', 'beneficiary', 'account', 'currency', 'paymentTerm'])
            ->latest();

        $this->applySearch($request, $query, ['lc_no', 'issuing_bank']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'LC List')) {
            return $file;
        }

        $data['lcs'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.lc.lcs.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Lc::count();

        return view('admin.lc.lcs.view', $data);
    }

    public function create()
    {
        return view('admin.lc.lcs.create', $this->lookups());
    }

    public function store(LcRequest $request)
    {
        Lc::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active', 'base_amount' => round((float) $request->input('amount', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'LC successfully added'];

        return $this->backTo('admin.lc.index')->withNotify($notify);
    }

    public function show(Lc $lc)
    {
        $related = [
            'lc_orders' => \App\Models\Lc\LcOrder::query()->where('lc_id', $lc->id)->latest('id')->get(),
            'lc_amendments' => \App\Models\Lc\LcAmendment::query()->where('lc_id', $lc->id)->latest('id')->get(),
            'btb_lcs' => \App\Models\Lc\BtbLc::query()->where('master_lc_id', $lc->id)->latest('id')->get(),
            'commercial_invoices' => \App\Models\Commercial\CommercialInvoice::query()->where('lc_id', $lc->id)->latest('id')->get(),
            'lc_document_submissions' => \App\Models\Lc\LcDocumentSubmission::query()->where('lc_id', $lc->id)->latest('id')->get(),
            'export_loans' => \App\Models\Lc\ExportLoan::query()->where('lc_id', $lc->id)->latest('id')->get(),
        ];

        return view('admin.lc.lcs.show', compact('lc', 'related'));
    }

    public function edit(Lc $lc)
    {
        return view('admin.lc.lcs.edit', array_merge(compact('lc'), $this->lookups($lc)));
    }

    public function update(LcRequest $request, Lc $lc)
    {
        $lc->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id(), 'base_amount' => round((float) $request->input('amount', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'LC successfully updated'];

        return $this->backTo('admin.lc.index')->withNotify($notify);
    }

    public function destroy(Lc $lc)
    {
        try {
            $lc->update(['deleted_id' => auth('admin')->id()]);
            $lc->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This LC is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'LC deleted successfully'];

        return $this->backTo('admin.lc.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Lc $item = null): array
    {
        return [
            'buyerOptions' => DB::table('users')
                ->whereIn('type', ['buyer', 'customer'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->buyer_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'beneficiaryOptions' => DB::table('users')
                ->whereIn('type', ['factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->beneficiary_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'accountOptions' => DB::table('accounts')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->account_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(bank_name, title), ifnull(concat(\' - \', account_number), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'currencyOptions' => DB::table('currencies')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->currency_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'paymentTermOptions' => DB::table('payment_terms')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->payment_term_id))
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
