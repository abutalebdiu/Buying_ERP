{{--
    Shipments for the order (design 7.9): each line's qty shipped against its limit, and the shipments,
    invoices and EXP forms that carry it. Expects $order.
--}}
@php
    use App\Support\Export;
    use App\Support\Sourcing;
    use Illuminate\Support\Facades\DB;

    $orderLines = DB::table('order_details')->whereNull('deleted_at')->where('order_id', $order->id)->orderBy('id')->pluck('id');
    $ships = DB::table('shipment_lines as l')->join('shipments as s', 's.id', '=', 'l.shipment_id')->whereNull('s.deleted_at')
        ->whereIn('l.order_detail_id', $orderLines)->groupBy('s.id', 's.code', 's.stage', 's.bl_no', 's.etd', 's.ship_mode')
        ->orderBy('s.id')->get(['s.id', 's.code', 's.stage', 's.bl_no', 's.etd', 's.ship_mode', DB::raw('sum(l.qty) as qty')]);
    $invoices = DB::table('commercial_invoices')->whereNull('deleted_at')->whereIn('shipment_id', $ships->pluck('id'))->get(['id', 'code', 'shipment_id', 'stage', 'total', 'currency_id']);
    $exps = DB::table('exp_forms')->whereNull('deleted_at')->whereIn('commercial_invoice_id', $invoices->pluck('id'))->get()->keyBy('commercial_invoice_id');
    $canShip = in_array($order->order_status ?: 'Draft', Export::SHIP_ORDER_STATUSES, true);
@endphp
<div class="col-12">
    <div class="card h-100 mb-0">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="erp-icon erp-icon-sm"><i class="bi bi-send"></i></span>
                <h6 class="erp-title mb-0">@lang('Shipments & Export Papers')</h6>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if ($canShip && adminCan('admin.proformainvoice.create'))
                    <a href="{{ route('admin.proformainvoice.create', ['buyer_id' => $order->customer_id, 'order_id' => $order->id]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-earmark-text"></i> @lang('Proforma Invoice')</a>
                @endif
                @if ($canShip && adminCan('admin.shipment.create'))
                    <a href="{{ route('admin.shipment.create', ['buyer_id' => $order->customer_id, 'business_model' => $order->business_model, 'ship_mode' => $order->ship_mode, 'incoterm_id' => $order->incoterm_id, 'loading_port_id' => $order->loading_port_id, 'discharge_port_id' => $order->destination_port_id]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-send"></i> @lang('New Shipment')</a>
                @endif
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-3">
                    <thead class="table-light"><tr><th>@lang('Order line')</th><th class="text-end">@lang('Ordered')</th><th class="text-end">@lang('Can ship')</th><th class="text-end">@lang('Shipped')</th><th class="text-end">@lang('On draft shipments')</th></tr></thead>
                    <tbody>
                    @foreach ($orderLines as $lineId)
                        @php([$limit] = Sourcing::lineLimit((int) $lineId))
                        @php($done = Export::shippedQty((int) $lineId, null, true))
                        @php($all = Export::shippedQty((int) $lineId))
                        <tr>
                            <td>{{ Sourcing::lineLabel($lineId, false) }}</td>
                            <td class="text-end">{{ Export::qty(DB::table('order_details')->where('id', $lineId)->value('qty')) }}</td>
                            <td class="text-end">{{ Export::qty($limit) }}</td>
                            <td class="text-end fw-semibold">{{ Export::qty($done) }}</td>
                            <td class="text-end">{{ Export::qty($all - $done) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($ships->isEmpty())
                <div class="text-muted small">@lang('No shipments yet.')</div>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>@lang('Shipment')</th><th>@lang('Stage')</th><th class="text-end">@lang('Qty from this order')</th><th>@lang('B/L or AWB')</th><th>@lang('Invoices')</th></tr></thead>
                        <tbody>
                        @foreach ($ships as $s)
                            <tr>
                                <td>@if (adminCan('admin.shipment.show'))<a href="{{ route('admin.shipment.show', $s->id) }}">{{ $s->code }}</a>@else{{ $s->code }}@endif</td>
                                <td>{!! Export::stageBadge($s->stage) !!}</td>
                                <td class="text-end">{{ Export::qty($s->qty) }}</td>
                                <td>{{ $s->bl_no ?: '-' }}</td>
                                <td class="small">
                                    @foreach ($invoices->where('shipment_id', $s->id) as $ci)
                                        <div>{{ $ci->code }} · {{ Export::currencyCode($ci->currency_id) }} {{ Export::money($ci->total) }} {!! Export::stageBadge($ci->stage) !!}
                                            @if ($exps->has($ci->id))@php($st = Export::expState($exps[$ci->id]))<span class="badge bg-{{ $st[2] }} {{ $st[2] === 'warning' ? 'text-dark' : '' }}">EXP {{ $exps[$ci->id]->exp_no }}</span>@endif
                                        </div>
                                    @endforeach
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
