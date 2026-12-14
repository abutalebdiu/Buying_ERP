{{-- A proforma invoice: its order, value, validity and the Print step. Expects $item (the PI). --}}
@php
    use App\Support\Export;
    use Illuminate\Support\Facades\DB;

    $order = DB::table('orders')->where('id', $item->order_id)->first(['id', 'oid', 'order_status']);
    $currency = Export::currencyCode($item->currency_id);
    $valid = $item->valid_until ? \Carbon\Carbon::parse($item->valid_until) : null;
    $cards = [
        ['PI Total', $currency . ' ' . Export::money($item->total), __('BDT :v', ['v' => Export::money($item->base_amount)]), 'bi-file-earmark-text', 'primary'],
        ['Order', $order?->oid ?: '-', $order ? __($order->order_status ?: 'Draft') : '', 'bi-bag-check', 'secondary'],
        ['Valid Until', $valid ? $valid->format('d M Y') : '-', $valid ? ($valid->isPast() ? __('Expired') : __(':d days left', ['d' => (int) now()->startOfDay()->diffInDays($valid, false)])) : __('No end date'), 'bi-calendar-check', $valid && $valid->isPast() ? 'danger' : 'success'],
    ];
@endphp

@include('admin.commercial.partials.cards')

<div class="d-flex flex-wrap gap-2 mt-3">
    @if (adminCan('admin.commercial.printpi'))
        <a href="{{ route('admin.commercial.printpi', $item->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> @lang('Print PI')</a>
    @endif
    @if ($order && adminCan('admin.ordermerch.show'))
        <a href="{{ route('admin.ordermerch.show', $order->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-bag"></i> {{ $order->oid }}</a>
    @endif
</div>
