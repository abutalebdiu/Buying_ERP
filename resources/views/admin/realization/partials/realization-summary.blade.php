{{--
    Export money received against a commercial invoice (design 7.12): what came, what was written off as short,
    bank charges, and where the money went (ERQ, BTB bills, packing credit, the factory, our commission).
    Money of the factory's own export (its LC, commission only) is tracked here but not shared out.
    Expects $item (the realization).
--}}
@php
    use App\Support\Export;
    use App\Support\Income;
    use Carbon\Carbon;
    use Illuminate\Support\Facades\DB;

    $code = Export::currencyCode($item->currency_id);
    $ci = Income::ci($item->commercial_invoice_id);
    $ours = $ci && Income::ciIsOurs($ci);
    $row = (object) $item->getAttributes();
    $net = Income::net($row);
    $shared = Income::distributed((int) $item->id);
    $left = round($net - $shared, 4);
    $toCome = $ci ? Income::ciOpen($ci) : 0;
    $exp = $ci ? DB::table('exp_forms')->whereNull('deleted_at')->where('commercial_invoice_id', $ci->id)->first() : null;
    $expState = $exp ? Export::expState($exp) : null;
    $via = $item->lc_document_submission_id ? DB::table('lc_document_submissions')->where('id', $item->lc_document_submission_id)->first(['id', 'code'])
        : ($item->bill_submission_id ? DB::table('bill_submissions')->where('id', $item->bill_submission_id)->first(['id', 'code']) : null);

    // Where the money can still go: records of this export with money open on them.
    $suggest = [];
    if ($ours && $left > 0.005 && $ci) {
        $orders = DB::table('shipment_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')->where('l.shipment_id', $ci->shipment_id)->distinct()->pluck('d.order_id');
        foreach (DB::table('commission_invoices')->whereNull('deleted_at')->where('status', 'Active')->where('shipment_id', $ci->shipment_id)->where('currency_id', $item->currency_id)->get() as $i) {
            if (($o = Income::invoiceOpen($i)) > 0.005) {
                $suggest[] = ['commission', __('Commission invoice :c', ['c' => $i->code]), min($o, $left), ['commission_invoice_id' => $i->id]];
            }
        }
        foreach (DB::table('factory_payables')->whereNull('deleted_at')->where('status', 'Active')->whereIn('order_id', $orders)->where('currency_id', $item->currency_id)->get() as $p) {
            if (($o = Income::payableSettled($p)['open']) > 0.005) {
                $suggest[] = ['factory', __('Factory payable :p', ['p' => $p->code]), min($o, $left), ['factory_payable_id' => $p->id]];
            }
        }
        if ($ci->lc_id || $ci->sales_contract_id) {
            $under = fn ($q, $lcCol) => $q->where(fn ($w) => $w->when($ci->lc_id, fn ($x) => $x->where($lcCol, $ci->lc_id))
                ->when($ci->sales_contract_id, fn ($x) => $x->orWhere('sales_contract_id', $ci->sales_contract_id)));
            $bills = $under(DB::table('btb_acceptances as a')->join('btb_lcs as b', 'b.id', '=', 'a.btb_lc_id'), 'b.master_lc_id')
                ->whereNotNull('a.accepted_on')->whereNull('a.paid_on')->orderBy('a.maturity_on')->get(['a.id', 'a.bill_no', 'b.btb_no']);
            foreach ($bills as $b) {
                $debt = Income::refDebt('btb', $b->id);
                if (($o = Income::debtOpen('btb', $b->id)) > 0.005) {
                    $suggest[] = ['btb', __('BTB bill :b (:l), :c :o owed', ['b' => $b->bill_no, 'l' => $b->btb_no, 'c' => Export::currencyCode($debt['currency_id']), 'o' => Export::money($o)]), min(Income::fromDebt($o, $item, $debt), $left), ['btb_acceptance_id' => $b->id]];
                }
            }
            foreach ($under(DB::table('export_loans')->whereNull('deleted_at'), 'lc_id')->get(['id', 'code']) as $l) {
                $debt = Income::refDebt('pc', $l->id);
                if (($o = Income::debtOpen('pc', $l->id)) > 0.005) {
                    $suggest[] = ['pc', __('Repay :l, :c :o owed', ['l' => $l->code, 'c' => Export::currencyCode($debt['currency_id']), 'o' => Export::money($o)]), min(Income::fromDebt($o, $item, $debt), $left), ['export_loan_id' => $l->id]];
                }
            }
        }
    }
    $cards = [
        ['Invoice Value', $code . ' ' . Export::money($item->invoice_value), $ci ? $ci->code : '', 'bi-file-earmark-text', 'primary'],
        ['Received', $code . ' ' . Export::money($item->realized_amount), (float) $item->short_amount > 0 ? __('Short :s', ['s' => Export::money($item->short_amount)]) : ($toCome > 0.005 ? __(':t still to come', ['t' => Export::money($toCome)]) : __('Invoice fully settled')), 'bi-cash-coin', (float) $item->short_amount > 0 ? 'warning' : 'success'],
        ['After Bank Charges', $code . ' ' . Export::money($net), __('BDT :a', ['a' => Export::money($net * (float) $item->exchange_rate)]), 'bi-bank', 'info'],
        $ours
            ? ['Shared Out', $code . ' ' . Export::money($shared), $left > 0.005 ? __(':l not yet shared', ['l' => Export::money($left)]) : __('All of it'), 'bi-diagram-3', $left > 0.005 ? 'warning' : 'success']
            : ['Shared Out', '-', __('Factory\'s export: tracking only'), 'bi-eye', 'secondary'],
    ];
@endphp

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-cash-coin"></i></span>
            <h6 class="erp-title mb-0">@lang('Export Money')</h6>
            @if (! $ours)
                <span class="badge bg-light text-dark border">@lang('Tracking: the factory\'s export')</span>
            @endif
            @if ($expState)
                <span class="badge bg-{{ $expState[2] }}">EXP {{ $exp->exp_no }} · {{ $expState[1] }}</span>
            @endif
            @if ($via)
                <span class="small text-muted">@lang('Through') {{ $via->code }}</span>
            @endif
        </div>
    </div>
    <div class="card-body pt-0">
        @include('admin.commercial.partials.cards')
        @if ((float) $item->short_amount > 0 && $item->short_reason)
            <div class="small mt-2"><i class="bi bi-exclamation-circle text-warning"></i> @lang('Short because:') {{ $item->short_reason }}</div>
        @endif
        @if ($suggest)
            <div class="mt-3">
                <div class="small fw-semibold mb-1">@lang('Still to pay from this money')</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>@lang('Goes To')</th><th>@lang('Record')</th><th class="text-end">@lang('Up To') ({{ $code }})</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($suggest as [$head, $label, $amount, $ref])
                                <tr>
                                    <td>{{ __(Income::DIST_HEADS[$head]) }}</td>
                                    <td>{{ $label }}</td>
                                    <td class="text-end">{{ Export::money($amount) }}</td>
                                    <td class="text-end">
                                        @if (adminCan('admin.realizationdistribution.create'))
                                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.realizationdistribution.create', array_merge(['realization_id' => $item->id, 'head' => $head, 'amount' => round($amount, 2)], $ref)) }}">@lang('Add')</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
        <div class="small text-muted mt-2">
            <i class="bi bi-info-circle"></i>
            @lang('The ERQ share and the bank\'s deductions follow the bank\'s advice; enter them as the bank gives them. Nothing posts to the ledger until Finance is set up.')
        </div>
    </div>
</div>
