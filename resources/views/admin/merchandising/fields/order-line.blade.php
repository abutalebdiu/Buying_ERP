{{--
    "Order Line": only the lines of the order this row belongs to (from the order field, the
    page it was opened from, or the row itself). The request checks the line belongs to the order.
--}}
@php
    $lineValue = (string) old('order_detail_id', $item?->order_detail_id ?? request()->query('order_detail_id'));
    $lineOrderId = old('order_id', $item?->order_id ?? request()->query('order_id'))
        ?: ($lineValue ? \Illuminate\Support\Facades\DB::table('order_details')->where('id', $lineValue)->value('order_id') : null);
    $lineOptions = \Illuminate\Support\Facades\DB::table('order_details as d')
        ->leftJoin('styles as s', 's.id', '=', 'd.style_id')
        ->leftJoin('products as p', 'p.id', '=', 'd.product_id')
        ->leftJoin('colors as c', 'c.id', '=', 'd.color_id')
        ->where('d.order_id', $lineOrderId ?: 0)->whereNull('d.deleted_at')->orderBy('d.id')
        ->get(['d.id', 's.style_no', 'p.name', 'c.name as color', 'd.qty'])
        ->mapWithKeys(fn ($l) => [$l->id => collect([$l->style_no ?: $l->name, $l->color])->filter()->implode(' · ') . ' (' . rtrim(rtrim(number_format((float) $l->qty, 3), '0'), '.') . ' ' . __('pcs') . ')']);
@endphp
<x-form-field label="Order Line" name="order_detail_id" width="col-12 col-md-4" :required="request()->routeIs('admin.ordersizebreakdown.*')"
              :hint="request()->routeIs('admin.orderdelivery.*') ? 'Leave empty when the delivery covers the whole order.' : null">
    <select id="order_detail_id" name="order_detail_id" class="form-select {{ $invalid('order_detail_id') }}" @required(request()->routeIs('admin.ordersizebreakdown.*'))>
        <option value="">{{ request()->routeIs('admin.orderdelivery.*') ? __('Whole order') : __('Select Order Line') }}</option>
        @foreach ($lineOptions as $optionId => $optionLabel)
            <option value="{{ $optionId }}" @selected($lineValue === (string) $optionId)>{{ $optionLabel }}</option>
        @endforeach
    </select>
</x-form-field>
