{{--
    Commission and money for the order (design 7.12, D03 to D05): commission earned on what has shipped, billed,
    received and still open; what we owe factories on a pass-through order; buyer claims. Expects $order.
--}}
@php
    use App\Support\Export;
    use App\Support\Income;
    use Illuminate\Support\Facades\DB;

    $earned = Income::orderEarned((int) $order->id);
    $invs = DB::table('commission_invoices')->whereNull('deleted_at')->where('order_id', $order->id)->orderBy('id')->get()
        ->map(function ($i) {
            $i->received = Income::receivedOn((int) $i->id);
            $i->open = Income::invoiceOpen($i);
            [$i->state, $i->state_label] = Income::invoiceState($i);

            return $i;
        });
    $live = $invs->where('status', '!=', 'Inactive');
    $billed = (float) $live->sum('amount');
    $received = (float) $live->sum('received');
    $open = (float) $live->sum('open');
    $passThrough = $order->money_path === 'pass_through';
    $payables = $passThrough ? DB::table('factory_payables as p')->whereNull('p.deleted_at')->where('p.order_id', $order->id)
        ->leftJoin('users as f', 'f.id', '=', 'p.factory_id')->orderBy('p.id')
        ->get(['p.*', DB::raw('coalesce(f.code, f.company_name, f.name) as factory')])
        ->map(function ($p) {
            $p->open = $p->status === 'Inactive' ? 0 : Income::payableSettled($p)['open'];

            return $p;
        }) : collect();
    $claims = DB::table('buyer_claims')->whereNull('deleted_at')->where('order_id', $order->id)->orderBy('id')->get();
    $cur = Export::currencyCode($order->currency_id);
    $isAgency = $order->business_model === 'agency';
@endphp
<div class="col-12">
    <div class="card h-100 mb-0">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="erp-icon erp-icon-sm"><i class="bi bi-cash-coin"></i></span>
                <h6 class="erp-title mb-0">@lang('Commission & Money')</h6>
                <span class="badge bg-{{ Income::atShipment() ? 'info' : 'success' }}">{{ Income::atShipment() ? __('Income at shipment (IFRS 15)') : __('Income when received') }}</span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if ($isAgency && $order->confirmed_at && adminCan('admin.commissioninvoice.create'))
                    <a href="{{ route('admin.commissioninvoice.create', ['order_id' => $order->id]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-receipt"></i> @lang('Commission Invoice')</a>
                @endif
                @if ($passThrough && adminCan('admin.factorypayable.create'))
                    <a href="{{ route('admin.factorypayable.create', ['order_id' => $order->id]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-building"></i> @lang('Factory Payable')</a>
                @endif
                @if (adminCan('admin.buyerclaim.create'))
                    <a href="{{ route('admin.buyerclaim.create', ['order_id' => $order->id, 'buyer_id' => $order->customer_id]) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-exclamation-octagon"></i> @lang('Buyer Claim')</a>
                @endif
            </div>
        </div>
        <div class="card-body">
            @if ($isAgency)
                <div class="row g-2 mb-3 text-center">
                    @foreach ([['Earned on Shipped Goods', $earned, ''], ['Billed', $billed, $earned - $billed > 0.005 ? __(':a not billed', ['a' => Export::money($earned - $billed)]) : ''], ['Received', $received, ''], ['Still Open', $open, '']] as [$label, $value, $sub])
                        <div class="col-6 col-md-3"><div class="border rounded p-2 h-100">
                            <div class="small text-muted">{{ __($label) }}</div>
                            <div class="fw-semibold">{{ $cur }} {{ Export::money($value) }}</div>
                            @if ($sub)<div class="small text-warning">{{ $sub }}</div>@endif
                        </div></div>
                    @endforeach
                </div>
                @if ($invs->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-3">
                            <thead class="table-light"><tr><th>@lang('Commission invoice')</th><th class="text-end">@lang('Amount')</th><th class="text-end">@lang('Received')</th><th class="text-end">@lang('Open')</th><th>@lang('Status')</th></tr></thead>
                            <tbody>
                            @foreach ($invs as $i)
                                <tr>
                                    <td>@if (adminCan('admin.commissioninvoice.show'))<a href="{{ route('admin.commissioninvoice.show', $i->id) }}" class="fw-semibold">{{ $i->code }}</a>@else{{ $i->code }}@endif</td>
                                    <td class="text-end">{{ Export::money($i->amount) }}</td>
                                    <td class="text-end">{{ Export::money($i->received) }}</td>
                                    <td class="text-end fw-semibold">{{ Export::money($i->open) }}</td>
                                    <td>{!! Income::badge($i->state, $i->state_label) !!}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @else
                <div class="small text-muted mb-3">@lang('Direct export order: no commission. Our income is the export money less what we pay.')</div>
            @endif

            @if ($passThrough)
                <h6 class="small fw-semibold text-muted text-uppercase">@lang('Owed to factories (pass-through, D04)')</h6>
                @forelse ($payables as $p)
                    <div class="d-flex justify-content-between small mb-1">
                        <span>@if (adminCan('admin.factorypayable.show'))<a href="{{ route('admin.factorypayable.show', $p->id) }}">{{ $p->code }}</a>@else{{ $p->code }}@endif · {{ $p->factory }}</span>
                        <span>{{ $cur }} {{ Export::money($p->amount) }} · <strong>{{ __('open :a', ['a' => Export::money($p->open)]) }}</strong></span>
                    </div>
                @empty
                    <div class="small text-muted mb-2">@lang('No factory payable yet. Add one once the goods ship.')</div>
                @endforelse
            @endif

            @if ($claims->isNotEmpty())
                <h6 class="small fw-semibold text-muted text-uppercase mt-3">@lang('Buyer claims')</h6>
                @foreach ($claims as $c)
                    <div class="d-flex justify-content-between small mb-1">
                        <span>@if (adminCan('admin.buyerclaim.show'))<a href="{{ route('admin.buyerclaim.show', $c->id) }}">{{ $c->code }}</a>@else{{ $c->code }}@endif · {{ __(Income::CLAIM_TYPES[$c->claim_type ?? ''] ?? (string) $c->claim_type) }}</span>
                        <span>{!! Income::badge($c->stage, __(Income::CLAIM_STAGES[$c->stage ?? ''] ?? $c->stage)) !!} {{ Export::currencyCode($c->currency_id) }} {{ Export::money((float) $c->agreed_amount > 0 ? $c->agreed_amount : $c->claimed_amount) }}</span>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>
