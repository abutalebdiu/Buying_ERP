{{--
    Stock held for the order (design 7.8): its reservations, open or released, with how much of each
    item the warehouse holds. Expects $order and $here (this page's path, to come back to after adding).
--}}
@php
    use App\Support\Inventory;
    use Illuminate\Support\Facades\DB;

    $holds = DB::table('reservations as r')->join('products as p', 'p.id', '=', 'r.product_id')->join('warehouses as w', 'w.id', '=', 'r.warehouse_id')
        ->whereNull('r.deleted_at')->where('r.order_id', $order->id)->orderByRaw('r.released_at is not null')->orderByDesc('r.id')
        ->get(['r.id', 'r.product_id', 'r.warehouse_id', 'r.qty', 'r.released_at', 'p.name as product', 'w.name as warehouse']);
    $canReserve = in_array($order->order_status ?: 'Draft', ['Confirmed', 'In production'], true);
    $openQty = $holds->whereNull('released_at')->sum('qty');
@endphp
<div class="col-12">
    <div class="card h-100 mb-0">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="erp-icon erp-icon-sm"><i class="bi bi-lock"></i></span>
                <h6 class="erp-title mb-0">@lang('Stock Held for this Order')</h6>
                @if ($openQty > 0)<span class="badge bg-warning text-dark">{{ __(':q units held', ['q' => Inventory::qty($openQty)]) }}</span>@endif
            </div>
            @if ($canReserve && adminCan('admin.reservation.create'))
                <a href="{{ route('admin.reservation.create', ['order_id' => $order->id, 'return_to' => $here]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-lock"></i> @lang('Reserve Stock')</a>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>@lang('Item')</th><th>@lang('Warehouse')</th><th class="text-end">@lang('Held')</th><th class="text-end">@lang('On Hand There')</th><th>@lang('State')</th></tr></thead>
                    <tbody>
                    @forelse ($holds as $h)
                        <tr>
                            <td>@if (adminCan('admin.reservation.show'))<a href="{{ route('admin.reservation.show', $h->id) }}">{{ $h->product }}</a>@else{{ $h->product }}@endif</td>
                            <td>{{ $h->warehouse }}</td>
                            <td class="text-end fw-semibold">{{ Inventory::qty($h->qty) }}</td>
                            <td class="text-end">{{ Inventory::qty(Inventory::onHand((int) $h->product_id, (int) $h->warehouse_id)) }}</td>
                            <td>@if ($h->released_at)<span class="badge bg-secondary">{{ __('Released :d', ['d' => \Carbon\Carbon::parse($h->released_at)->format('d M Y')]) }}</span>@else<span class="badge bg-warning text-dark">@lang('Held')</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">{{ $canReserve ? __('No stock held. Reserve fabric, trims or samples in a warehouse so nobody else uses them.') : __('Stock can be reserved once the order is confirmed.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
