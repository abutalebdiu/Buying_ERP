{{-- A packing list's totals and its Print step. Expects $item (the packing list). --}}
@php
    use App\Support\Export;
    use Illuminate\Support\Facades\DB;

    $shipment = DB::table('shipments')->where('id', $item->shipment_id)->first();
    $t = $shipment ? Export::shipmentTotals($shipment->id) : null;
    $packed = DB::table('cartons')->where('packing_list_id', $item->id)->get()->sum(fn ($c) => Export::cartonPcs($c));
    $locked = $shipment && ($shipment->stage ?: 'draft') !== 'draft';
    $cards = [
        ['Cartons', number_format((int) $item->total_cartons), $locked ? __('Fixed: the shipment has left') : __('Add carton ranges below'), 'bi-boxes', 'primary'],
        ['Pieces Packed', Export::qty($packed), $t ? __('of :q pcs on the shipment', ['q' => Export::qty($t->qty)]) : '', 'bi-box-seam', $t && $packed + 0.0005 >= $t->qty ? 'success' : 'warning'],
        ['Weight (kg)', Export::money($item->gross_kg, 1), __('Net :n kg', ['n' => Export::money($item->net_kg, 1)]), 'bi-speedometer2', 'secondary'],
        ['Volume', Export::money($item->cbm, 3) . ' CBM', __('From carton sizes'), 'bi-rulers', 'secondary'],
    ];
@endphp

@include('admin.commercial.partials.cards')

<div class="d-flex flex-wrap gap-2 mt-3">
    @if (adminCan('admin.commercial.printpl'))
        <a href="{{ route('admin.commercial.printpl', $item->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> @lang('Print Packing List')</a>
    @endif
    @if ($shipment && adminCan('admin.shipment.show'))
        <a href="{{ route('admin.shipment.show', $shipment->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-send"></i> {{ $shipment->code }}</a>
    @endif
</div>
