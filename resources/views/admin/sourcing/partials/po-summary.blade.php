{{--
    A factory PO's state: its step (draft, issued, closed, cancelled) and the buttons to move it,
    the figures from its lines, and who pays the factory (D04: on the commission-only path the
    buyer pays the factory direct, so the PO is no payable of ours). Expects $item (the PO).
--}}
@php
    use App\Support\Sourcing;

    $stage = $item->stage ?: 'draft';
    $next = Sourcing::STAGES[$stage] ?? [];
    $poLines = \Illuminate\Support\Facades\DB::table('factory_po_lines')->where('factory_po_id', $item->id);
    $lineCount = (clone $poLines)->count();
    $poQty = (float) (clone $poLines)->sum('qty');
    $order = \Illuminate\Support\Facades\DB::table('orders')->where('id', $item->order_id)->first(['id', 'oid', 'business_model', 'money_path', 'order_status']);
    $cur = $item->currency?->code;
    $commissionOnly = $order && $order->business_model === 'agency' && $order->money_path === 'commission_only';
    $issuer = $item->issued_by ? \Illuminate\Support\Facades\DB::table('admins')->where('id', $item->issued_by)->value('name') : null;
    $quote = $item->rfq_quote_id ? \Illuminate\Support\Facades\DB::table('rfq_quotes as q')->join('rfqs as r', 'r.id', '=', 'q.rfq_id')->where('q.id', $item->rfq_quote_id)->first(['r.id', 'r.code']) : null;
@endphp

<div class="row g-3 mt-0">
    @foreach ([
        ['Step', __(Sourcing::STAGE_LABELS[$stage] ?? $stage), $item->issued_at ? __('Issued') . ' ' . \Carbon\Carbon::parse($item->issued_at)->format('d M Y') . ($issuer ? ' · ' . $issuer : '') : __('Not issued yet'), 'bi-flag', Sourcing::STAGE_COLORS[$stage] ?? 'secondary'],
        ['PO Qty', Sourcing::qty($poQty), trans_choice(':n line|:n lines', $lineCount, ['n' => $lineCount]) . ' · ' . __('pcs'), 'bi-box-seam', 'primary'],
        ['PO Value', number_format((float) $item->total, 2), $cur, 'bi-currency-exchange', 'primary'],
        ['In BDT', number_format((float) $item->base_total, 2), __('at') . ' ' . rtrim(rtrim(number_format((float) $item->exchange_rate, 6), '0'), '.'), 'bi-bank', 'secondary'],
    ] as [$label, $value, $sub, $icon, $color])
        <div class="col-6 col-lg-3">
            <div class="card h-100 mb-0 border-start border-3 border-{{ $color }}">
                <div class="card-body py-3">
                    <div class="text-muted small text-uppercase"><i class="bi {{ $icon }}"></i> {{ __($label) }}</div>
                    <div class="fs-4 fw-semibold">{{ $value }}</div>
                    <div class="small text-muted">{{ $sub }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-diagram-3"></i></span>
            <h6 class="erp-title mb-0">@lang('Order & payment')</h6>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($order && adminCan('admin.ordermerch.show'))
                <a href="{{ route('admin.ordermerch.show', $order->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-bag-check"></i> {{ $order->oid ?: __('Order') . ' #' . $order->id }}</a>
            @endif
            @if ($quote && adminCan('admin.rfq.show'))
                <a href="{{ route('admin.rfq.show', $quote->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-bar-chart-steps"></i> {{ $quote->code }}</a>
            @endif
            @if ($next && adminCan('admin.sourcing.postage'))
                @foreach (array_diff($next, ['cancelled']) as $to)
                    <form method="POST" action="{{ route('admin.sourcing.postage', $item->id) }}">@csrf
                        <input type="hidden" name="to" value="{{ $to }}">
                        <button class="btn btn-sm {{ $to === 'issued' ? 'btn-primary' : 'btn-success' }}" @disabled($to === 'issued' && ! $lineCount)>
                            <i class="bi {{ $to === 'issued' ? 'bi-send' : 'bi-check2-all' }}"></i> {{ $to === 'issued' ? __('Issue PO') : __('Close PO') }}
                        </button>
                    </form>
                @endforeach
                @if (in_array('cancelled', $next, true))
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-danger dropdown-toggle" data-bs-toggle="dropdown" type="button"><i class="bi bi-x-circle"></i> @lang('Cancel PO')</button>
                        <div class="dropdown-menu dropdown-menu-end p-3" style="min-width: 18rem">
                            <form method="POST" action="{{ route('admin.sourcing.postage', $item->id) }}">@csrf
                                <input type="hidden" name="to" value="cancelled">
                                <label class="form-label" for="po_cancel_reason">@lang('Reason') <span class="text-danger">*</span></label>
                                <input type="text" name="reason" id="po_cancel_reason" class="form-control form-control-sm mb-2" maxlength="500" required>
                                <button class="btn btn-danger btn-sm w-100">@lang('Cancel this PO')</button>
                            </form>
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </div>
    <div class="card-body">
        <dl class="row erp-detail mb-0">
            <div class="col-6 col-md-3"><dt>@lang('Model')</dt><dd>{{ __(\App\Support\OrderMerch::MODELS[$item->business_model ?? ''] ?? '-') }}</dd></div>
            <div class="col-6 col-md-3"><dt>@lang('Order Status')</dt><dd>{{ __($order->order_status ?? 'Draft') }}</dd></div>
            <div class="col-12 col-md-6"><dt>@lang('Who pays the factory')</dt><dd>
                @if ($commissionOnly)
                    @lang('The buyer pays the factory direct (commission only). This PO is our record of the order, not a payable.')
                @else
                    @lang('We pay the factory: the PO value becomes a payable once the goods are received.')
                @endif
            </dd></div>
        </dl>
        @if ($stage === 'draft')
            <div class="small text-muted mt-2"><i class="bi bi-info-circle"></i> @lang('Add the order lines, then issue the PO. Once issued its lines are fixed; a change means cancelling it and issuing a new one.')</div>
        @elseif ($stage === 'issued')
            <div class="small text-muted mt-2"><i class="bi bi-lock"></i> @lang('Issued: the lines are fixed. The factory can now report production on this order.')</div>
        @endif
    </div>
</div>
