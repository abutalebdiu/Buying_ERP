{{--
    "Order Line" on an invoice line or a carton: only the lines that are on the shipment, each with
    what is still to invoice or pack. The request checks it again (App\Rules\OnShipment).
--}}
@php
    use App\Support\Export;
    use Illuminate\Support\Facades\DB;

    $lineValue = (string) old('order_detail_id', $item?->order_detail_id ?? request()->query('order_detail_id'));
    $isCarton = isset($item) ? $item instanceof \App\Models\Commercial\Carton : request()->routeIs('admin.carton.*');
    $parentId = $isCarton ? old('packing_list_id', $item?->packing_list_id ?? request()->query('packing_list_id')) : old('commercial_invoice_id', $item?->commercial_invoice_id ?? request()->query('commercial_invoice_id'));
    $shipmentId = $parentId ? DB::table($isCarton ? 'packing_lists' : 'commercial_invoices')->where('id', $parentId)->value('shipment_id') : null;
    $lineOptions = DB::table('shipment_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')
        ->leftJoin('orders as o', 'o.id', '=', 'd.order_id')->leftJoin('styles as s', 's.id', '=', 'd.style_id')
        ->leftJoin('products as p', 'p.id', '=', 'd.product_id')->leftJoin('colors as c', 'c.id', '=', 'd.color_id')
        ->where('l.shipment_id', $shipmentId ?: 0)->orderBy('l.id')
        ->get(['d.id', 'o.oid', 's.style_no', 'p.name', 'c.name as color', 'l.qty', 'd.price', 'd.color_id'])
        ->mapWithKeys(function ($l) use ($item, $isCarton, $shipmentId) {
            $done = $isCarton ? Export::packedQty((int) $shipmentId, (int) $l->id, $item?->id) : Export::invoicedQty((int) $shipmentId, (int) $l->id, $item?->id);
            $left = max(0, (float) $l->qty - $done);
            $name = ($l->oid ? $l->oid . ' - ' : '') . collect([$l->style_no ?: $l->name, $l->color])->filter()->implode(' · ');
            $what = $isCarton ? __(':left of :qty pcs still to pack') : __(':left of :qty pcs still to invoice');

            return [$l->id => ['label' => $name . ' · ' . strtr($what, [':left' => Export::qty($left), ':qty' => Export::qty($l->qty)]), 'left' => $left, 'price' => (float) $l->price, 'color' => $l->color_id]];
        });
@endphp
<x-form-field label="Order Line" name="order_detail_id" width="col-12 col-md-6" required
              hint="{{ $isCarton ? __('Lines on this shipment. Pieces in these cartons may not pass what the shipment carries.') : __('Lines on this shipment. Qty and price fill in from the shipment and the order.') }}">
    <select id="order_detail_id" name="order_detail_id" class="form-select {{ $invalid('order_detail_id') }}" required>
        <option value="">@lang('Select Order Line')</option>
        @foreach ($lineOptions as $optionId => $option)
            <option value="{{ $optionId }}" data-left="{{ $option['left'] }}" data-price="{{ $option['price'] }}" data-color="{{ $option['color'] }}" @selected($lineValue === (string) $optionId)>{{ $option['label'] }}</option>
        @endforeach
    </select>
</x-form-field>
@push('script')
    <script>
        (function () {
            const line = document.getElementById('order_detail_id');
            line?.addEventListener('change', function () {
                const opt = line.selectedOptions[0];
                if (!opt) return;
                const qty = document.getElementById('qty');
                const price = document.getElementById('unit_price');
                const color = document.getElementById('color_id');
                if (opt.dataset.left && qty && (!qty.value || Number(qty.value) === 0)) qty.value = Math.floor(Number(opt.dataset.left));
                if (opt.dataset.price && price && (!price.value || Number(price.value) === 0)) price.value = opt.dataset.price;
                if (opt.dataset.color && color && !color.value) { color.value = opt.dataset.color; color.dispatchEvent(new Event('change')); }
            });
        })();
    </script>
@endpush
