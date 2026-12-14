{{--
    "Order Line" on a factory PO line: only the lines of the PO's order, each with what is still
    open (line qty less what other POs hold). The request checks the line belongs to the order.
--}}
@php
    $lineValue = (string) old('order_detail_id', $item?->order_detail_id ?? request()->query('order_detail_id'));
    $poId = old('factory_po_id', $item?->factory_po_id ?? request()->query('factory_po_id'));
    $poOrderId = $poId ? \Illuminate\Support\Facades\DB::table('factory_pos')->where('id', $poId)->value('order_id') : null;
    $lineOptions = \Illuminate\Support\Facades\DB::table('order_details as d')
        ->leftJoin('styles as s', 's.id', '=', 'd.style_id')
        ->leftJoin('products as p', 'p.id', '=', 'd.product_id')
        ->leftJoin('colors as c', 'c.id', '=', 'd.color_id')
        ->where('d.order_id', $poOrderId ?: 0)->whereNull('d.deleted_at')->orderBy('d.id')
        ->get(['d.id', 's.style_no', 'p.name', 'c.name as color', 'd.qty', 'd.factory_price'])
        ->mapWithKeys(function ($l) use ($item) {
            $open = (float) $l->qty - \App\Support\Sourcing::lineOnPos($l->id, $item?->id);
            $name = collect([$l->style_no ?: $l->name, $l->color])->filter()->implode(' · ');

            return [$l->id => ['label' => $name . ' · ' . __(':open of :qty pcs open', ['open' => \App\Support\Sourcing::qty(max($open, 0)), 'qty' => \App\Support\Sourcing::qty($l->qty)]), 'price' => (float) $l->factory_price, 'open' => max($open, 0)]];
        });
@endphp
<x-form-field label="Order Line" name="order_detail_id" width="col-12 col-md-4" required
              hint="Lines of this PO's order. The price fills in from the line's factory price.">
    <select id="order_detail_id" name="order_detail_id" class="form-select {{ $invalid('order_detail_id') }}" required>
        <option value="">@lang('Select Order Line')</option>
        @foreach ($lineOptions as $optionId => $option)
            <option value="{{ $optionId }}" data-price="{{ $option['price'] }}" data-open="{{ $option['open'] }}" @selected($lineValue === (string) $optionId)>{{ $option['label'] }}</option>
        @endforeach
    </select>
</x-form-field>
@push('script')
    <script>
        (function () {
            const line = document.getElementById('order_detail_id');
            line?.addEventListener('change', function () {
                const opt = line.selectedOptions[0];
                const qty = document.getElementById('qty');
                const price = document.getElementById('price');
                if (opt && opt.dataset.open && qty && (!qty.value || Number(qty.value) === 0)) qty.value = opt.dataset.open;
                if (opt && opt.dataset.price && price && (!price.value || Number(price.value) === 0)) price.value = opt.dataset.price;
            });
        })();
    </script>
@endpush
