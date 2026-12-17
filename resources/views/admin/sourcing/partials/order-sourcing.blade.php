{{--
    Sourcing & production on the order merchandising page: the factory POs on this order, how much
    of each line is on a PO, and production by stage against the order qty (design 7.6).
    Expects $order and $here (this page's path, to come back to after adding).
--}}
@php
    use App\Support\Sourcing;
    use Illuminate\Support\Facades\DB;

    $pos = DB::table('factory_pos as p')->leftJoin('users as f', 'f.id', '=', 'p.factory_id')->leftJoin('currencies as c', 'c.id', '=', 'p.currency_id')
        ->where('p.order_id', $order->id)->whereNull('p.deleted_at')->orderBy('p.id')
        ->get(['p.id', 'p.code', 'f.code as factory', 'p.stage', 'p.total', 'c.code as cur', 'p.ship_on',
            DB::raw('(select ifnull(sum(qty), 0) from factory_po_lines l where l.factory_po_id = p.id) as qty')]);
    $orderQty = (float) DB::table('order_details')->where('order_id', $order->id)->whereNull('deleted_at')->sum('qty');
    $onPo = (float) DB::table('factory_po_lines as l')->join('factory_pos as p', 'p.id', '=', 'l.factory_po_id')
        ->where('p.order_id', $order->id)->whereNull('p.deleted_at')->where('p.stage', '!=', 'cancelled')->sum('l.qty');
    $production = Sourcing::production($order->id);
    $canSource = in_array($order->order_status ?: 'Draft', Sourcing::SOURCING_ORDER_STATUSES, true);
    $pct = fn ($v) => $orderQty > 0 ? min(100, round($v / $orderQty * 100)) : 0;
@endphp
<div class="col-12">
    <div class="card h-100 mb-0">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="erp-icon erp-icon-sm"><i class="bi bi-truck"></i></span>
                <h6 class="erp-title mb-0">@lang('Sourcing & Production')</h6>
                <span class="badge bg-light text-dark">{{ Sourcing::qty($onPo) }} / {{ Sourcing::qty($orderQty) }} @lang('pcs on factory POs')</span>
            </div>
            @if ($canSource)
                <div class="d-flex gap-2">
                    @if (adminCan('admin.factorypo.create'))
                        <a href="{{ route('admin.factorypo.create', ['order_id' => $order->id, 'return_to' => $here]) }}" class="btn btn-primary btn-sm"><i class="bi bi-file-earmark-plus"></i> @lang('Factory PO')</a>
                    @endif
                    @if (adminCan('admin.productionupdate.create'))
                        <a href="{{ route('admin.productionupdate.create', ['order_id' => $order->id, 'return_to' => $here]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-activity"></i> @lang('Report Production')</a>
                    @endif
                </div>
            @endif
        </div>
        <div class="card-body">
            <div class="row g-4">
                <div class="col-12 col-xl-7">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>@lang('Factory PO')</th><th>@lang('Factory')</th><th class="text-end">@lang('Qty')</th><th class="text-end">@lang('Value')</th><th>@lang('Ex-Factory By')</th><th>@lang('Step')</th></tr>
                            </thead>
                            <tbody>
                            @forelse ($pos as $p)
                                <tr class="{{ $p->stage === 'cancelled' ? 'text-muted' : '' }}">
                                    <td>@if (adminCan('admin.factorypo.show'))<a href="{{ route('admin.factorypo.show', $p->id) }}" class="fw-semibold">{{ $p->code }}</a>@else {{ $p->code }} @endif</td>
                                    <td>{{ $p->factory }}</td>
                                    <td class="text-end">{{ Sourcing::qty($p->qty) }}</td>
                                    <td class="text-end text-nowrap">{{ $p->cur }} {{ number_format((float) $p->total, 2) }}</td>
                                    <td class="text-nowrap">{{ $p->ship_on ? \Carbon\Carbon::parse($p->ship_on)->format('d M Y') : '-' }}</td>
                                    <td><span class="badge bg-{{ Sourcing::STAGE_COLORS[$p->stage ?? ''] ?? 'secondary' }}">{{ __(Sourcing::STAGE_LABELS[$p->stage ?? ''] ?? $p->stage) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">
                                    {{ $canSource ? __('No factory PO yet.') : __('Factory POs are placed once the order is confirmed.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-12 col-xl-5">
                    <div class="small text-muted text-uppercase mb-2">@lang('Production against :qty pcs', ['qty' => Sourcing::qty($orderQty)])</div>
                    @foreach ($production as $key => $p)
                        <div class="mb-2">
                            <div class="d-flex justify-content-between small">
                                <span class="fw-semibold">{{ __($p['label']) }}</span>
                                <span>{{ Sourcing::qty($p['qty']) }} @lang('pcs') · {{ $pct($p['qty']) }}%
                                    @if ($p['defects'] > 0) <span class="text-danger">· {{ Sourcing::qty($p['defects']) }} @lang('defects')</span> @endif</span>
                            </div>
                            <div class="progress" style="height: 8px">
                                <div class="progress-bar {{ $pct($p['qty']) >= 100 ? 'bg-success' : '' }}" style="width: {{ $pct($p['qty']) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

