{{--
    "Order Line" on a shipment line: confirmed order lines of the shipment's buyer (and model and
    factory, when the shipment names them), each with what can still ship. The request checks it all
    again (App\Rules\ShipmentLineOrder, App\Rules\ShipQty).
--}}
@php
    use App\Support\Export;
    use App\Support\Sourcing;
    use Illuminate\Support\Facades\DB;

    $lineValue = (string) old('order_detail_id', $item?->order_detail_id ?? request()->query('order_detail_id'));
    $shipmentId = old('shipment_id', $item?->shipment_id ?? request()->query('shipment_id'));
    $ship = $shipmentId ? DB::table('shipments')->where('id', $shipmentId)->first(['buyer_id', 'factory_id', 'business_model']) : null;
    $lineOptions = DB::table('order_details as d')->join('orders as o', 'o.id', '=', 'd.order_id')
        ->leftJoin('styles as s', 's.id', '=', 'd.style_id')->leftJoin('products as p', 'p.id', '=', 'd.product_id')
        ->leftJoin('colors as c', 'c.id', '=', 'd.color_id')
        ->whereNull('d.deleted_at')->whereNull('o.deleted_at')
        ->where('o.customer_id', $ship->buyer_id ?? 0)
        ->where(fn ($q) => $q->whereIn('o.order_status', Export::SHIP_ORDER_STATUSES)->orWhere('d.id', $item?->order_detail_id ?? 0))
        ->when($ship?->business_model, fn ($q) => $q->where(fn ($w) => $w->where('o.business_model', $ship->business_model)->orWhereNull('o.business_model')))
        ->when($ship?->factory_id, fn ($q) => $q->where(fn ($w) => $w->where('d.factory_id', $ship->factory_id)->orWhereNull('d.factory_id')))
        ->orderBy('o.id')->orderBy('d.id')
        ->get(['d.id', 'o.oid', 'o.id as order_id', 's.style_no', 'p.name', 'c.name as color', 'd.qty', 'd.price'])
        ->mapWithKeys(function ($l) use ($item) {
            [$limit] = Sourcing::lineLimit((int) $l->id);
            $left = max(0, $limit - Export::shippedQty((int) $l->id, $item?->id));
            $name = ($l->oid ?: 'Order #' . $l->order_id) . ' - ' . collect([$l->style_no ?: $l->name, $l->color])->filter()->implode(' · ');

            return [$l->id => ['label' => $name . ' · ' . __(':left of :qty pcs left to ship', ['left' => Export::qty($left), 'qty' => Export::qty($l->qty)]), 'left' => $left]];
        });
@endphp
<x-form-field label="Order Line" name="order_detail_id" width="col-12 col-md-6" required
              hint="Confirmed order lines of this shipment's buyer. The qty fills in with what is left to ship.">
    <select id="order_detail_id" name="order_detail_id" class="form-select {{ $invalid('order_detail_id') }}" required>
        <option value="">@lang('Select Order Line')</option>
        @foreach ($lineOptions as $optionId => $option)
            <option value="{{ $optionId }}" data-left="{{ $option['left'] }}" @selected($lineValue === (string) $optionId)>{{ $option['label'] }}</option>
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
                if (opt && opt.dataset.left && qty && (!qty.value || Number(qty.value) === 0)) qty.value = Math.floor(Number(opt.dataset.left));
            });
        })();
    </script>
@endpush
