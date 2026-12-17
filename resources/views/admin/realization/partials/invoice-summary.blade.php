{{--
    A commission invoice (design 7.12, D03 to D05): the commission on each line of the shipment, fixed on the
    order at confirmation; what has come in (money received, commission kept from export money, credit notes);
    and when it counts as income under the company's rule. Expects $item (the commission invoice).
--}}
@php
    use App\Support\Export;
    use App\Support\Income;
    use App\Support\Sourcing;
    use Illuminate\Support\Facades\DB;

    $code = Export::currencyCode($item->currency_id);
    $row = (object) $item->getAttributes();
    $received = Income::receivedOn((int) $item->id);
    $credited = Income::creditedOn((int) $item->id);
    $open = Income::invoiceOpen($row);
    [$state, $stateLabel, $stateNote] = Income::invoiceState($row);
    $order = Income::order($item->order_id);
    $lines = DB::table('commission_invoice_lines')->where('commission_invoice_id', $item->id)->orderBy('id')->get();
    $kept = DB::table('realization_distributions as x')->join('realizations as z', 'z.id', '=', 'x.realization_id')->whereNull('z.deleted_at')
        ->where('x.head', 'commission')->where('x.commission_invoice_id', $item->id)->get(['z.id', 'z.code', 'z.value_on', 'x.amount']);
    $atShipment = Income::atShipment();
    // Income in BDT so far: at shipment the whole invoice at its rate; on receipt what has come, at the rate it came at.
    $incomeBdt = $atShipment ? (float) $item->base_amount : round(
        (float) DB::table('commission_receipt_allocations as a')->join('commission_receipts as r', 'r.id', '=', 'a.commission_receipt_id')->whereNull('r.deleted_at')
            ->where('a.commission_invoice_id', $item->id)->sum(DB::raw('a.amount * r.exchange_rate'))
        + (float) DB::table('realization_distributions as x')->join('realizations as z', 'z.id', '=', 'x.realization_id')->whereNull('z.deleted_at')
            ->where('x.head', 'commission')->where('x.commission_invoice_id', $item->id)->sum(DB::raw('x.amount * z.exchange_rate')), 2);
    $cards = [
        ['Commission', $code . ' ' . Export::money($item->amount), __('BDT :a at the order rate', ['a' => Export::money($item->base_amount)]), 'bi-receipt', 'primary'],
        ['Received', $code . ' ' . Export::money($received), $credited > 0 ? __('Credit notes :c', ['c' => Export::money($credited)]) : __(':n receipts', ['n' => DB::table('commission_receipt_allocations')->where('commission_invoice_id', $item->id)->count() + $kept->count()]), 'bi-cash-stack', $received > 0 ? 'success' : 'secondary'],
        ['Still Open', $code . ' ' . Export::money(max(0, $open)), $stateLabel . ($stateNote ? ' · ' . $stateNote : ''), 'bi-hourglass-split', Income::STATE_COLORS[$state] ?? 'secondary'],
        ['Income (BDT)', Export::money($incomeBdt), $atShipment ? __('Booked at shipment (IFRS 15)') : __('Counted as money comes (our rule)'), 'bi-graph-up-arrow', 'info'],
    ];
@endphp

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-receipt-cutoff"></i></span>
            <h6 class="erp-title mb-0">@lang('Commission Owed')</h6>
            {!! Income::badge($state, $stateLabel) !!}
            @if ($order)
                <span class="small text-muted">{{ $order->oid }} · {{ __(\App\Support\OrderMerch::MONEY_PATHS[$order->money_path ?? ''] ?? '') }}</span>
            @endif
        </div>
        @if ($open > 0.005 && $item->status !== 'Inactive' && adminCan('admin.commissionreceipt.create'))
            <a href="{{ route('admin.commissionreceipt.create', ['payer_id' => $item->payer_id, 'currency_id' => $item->currency_id]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-circle"></i> @lang('Money Received')</a>
        @endif
    </div>
    <div class="card-body pt-0">
        @include('admin.commercial.partials.cards')
        <div class="table-responsive mt-3">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr><th>@lang('Order Line')</th><th class="text-end">@lang('Shipped Pcs')</th><th>@lang('Commission Basis')</th><th class="text-end">@lang('Commission') ({{ $code }})</th></tr>
                </thead>
                <tbody>
                    @forelse ($lines as $l)
                        <tr>
                            <td>{{ Sourcing::lineLabel($l->order_detail_id, false) }}</td>
                            <td class="text-end">{{ Export::qty($l->qty) }}</td>
                            <td>{{ __(\App\Support\Commission::BASES[$l->basis ?? ''] ?? (string) $l->basis) }} @ {{ rtrim(rtrim(number_format((float) $l->rate, 4), '0'), '.') }}</td>
                            <td class="text-end">{{ Export::money($l->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted small">@lang('No commission lines.')</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($kept->count())
            <div class="small mt-2">
                <i class="bi bi-arrow-return-right text-success"></i> @lang('Kept from export money:')
                @foreach ($kept as $k)
                    <a href="{{ route('admin.realization.show', $k->id) }}">{{ $k->code }}</a> ({{ Export::money($k->amount) }}){{ $loop->last ? '' : ',' }}
                @endforeach
            </div>
        @endif
        <div class="small text-muted mt-2">
            <i class="bi bi-info-circle"></i>
            @lang('This invoice records what is owed to us (a receivable memo). Nothing posts to the ledger until Finance is set up.')
            {{ $atShipment ? __('The company counts commission as income when the goods ship (IFRS 15).') : __('The company counts commission as income when the money comes (D05); change this in the Commission Desk settings.') }}
            <br><span class="text-muted">{{ $atShipment ? 'মাল জাহাজে উঠলে কমিশন আয় ধরা হয় (IFRS 15)।' : 'কমিশন টাকা আসলে আয় ধরা হয় (D05)। নিয়ম বদলাতে Commission Desk-এর setting দেখুন।' }}</span>
        </div>
    </div>
</div>
