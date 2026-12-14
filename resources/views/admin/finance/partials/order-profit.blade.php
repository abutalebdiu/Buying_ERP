{{--
    The order's profit (design 7.13, plan step S49): what the books earned on it, and the costs entered in post
    costing against the plan from the cost sheet. Amounts in taka. Expects $order.
--}}
@php
    use App\Support\Export;
    use App\Support\Finance;

    $p = Finance::orderProfit((int) $order->id);
    $canFill = $order->confirmed_at && $order->business_model === 'direct' && adminCan('admin.finance.fillcosting');
@endphp
<div class="col-12">
    <div class="card h-100 mb-0">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="erp-icon erp-icon-sm"><i class="bi bi-graph-up-arrow"></i></span>
                <h6 class="erp-title mb-0">@lang('Order Profit')</h6>
                <span class="badge bg-light text-dark">BDT</span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if ($canFill)
                    <form method="POST" action="{{ route('admin.finance.fillcosting', $order->id) }}">
                        @csrf
                        <button class="btn btn-outline-primary btn-sm"><i class="bi bi-clipboard-data"></i> @lang('Plan from Cost Sheet')</button>
                    </form>
                @endif
                @if ($order->confirmed_at && adminCan('admin.postcosting.create'))
                    <a href="{{ route('admin.postcosting.create', ['order_id' => $order->id, 'return_to' => url()->current()]) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-plus-circle"></i> @lang('Add Cost')</a>
                @endif
            </div>
        </div>
        <div class="card-body">
            <div class="row g-2 mb-3 text-center">
                @foreach ([['Earned in the Books', $p['earned'], ''], ['Planned Cost', $p['planned'], ''], ['Actual Cost', $p['actual'], ''], ['Profit', $p['profit'], $p['margin'] === null ? '' : __(':m% margin', ['m' => $p['margin']])]] as [$label, $value, $sub])
                    <div class="col-6 col-md-3"><div class="border rounded p-2 h-100">
                        <div class="small text-muted">{{ __($label) }}</div>
                        <div class="fw-semibold {{ $label === 'Profit' && $value < 0 ? 'text-danger' : '' }}">{{ Export::money($value) }}</div>
                        @if ($sub)<div class="small text-muted">{{ $sub }}</div>@endif
                    </div></div>
                @endforeach
            </div>
            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="small fw-semibold mb-1">@lang('From the books')</div>
                    @forelse ($p['books'] as $b)
                        <div class="d-flex justify-content-between small"><span>{{ $b->code }} {{ __($b->name) }}</span><span class="{{ $b->net < 0 ? 'text-danger' : '' }}">{{ Export::money($b->net) }}</span></div>
                    @empty
                        <div class="small text-muted">@lang('Nothing posted for this order yet: income comes from final commercial invoices and commission, as the posting rules say.')</div>
                    @endforelse
                </div>
                <div class="col-lg-6">
                    <div class="small fw-semibold mb-1">@lang('Post costing')</div>
                    @forelse ($p['costs'] as $c)
                        <div class="d-flex justify-content-between small">
                            <span>@if (adminCan('admin.postcosting.edit'))<a href="{{ route('admin.postcosting.edit', [$c->id, 'return_to' => url()->current()]) }}">{{ $c->head ?: '-' }}</a>@else{{ $c->head ?: '-' }}@endif</span>
                            <span>{{ Export::money((float) $c->planned * (float) ($c->exchange_rate ?: 1)) }} / <strong>{{ (float) $c->actual == 0 ? __('not entered') : Export::money($c->base_amount) }}</strong></span>
                        </div>
                    @empty
                        <div class="small text-muted">{{ $order->business_model === 'direct' ? __('No costs entered. Plan them from the cost sheet, then enter only costs the books do not carry for this order (factory price, materials, CM, testing), so nothing counts twice.') : __('No costs entered. On a buying-house order enter only our own costs on it (samples, courier, travel); the factory price is not ours.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
