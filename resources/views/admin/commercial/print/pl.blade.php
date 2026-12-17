@extends('admin.commercial.print.layout')
@section('title', 'PACKING LIST')
@section('ref')
    <div><strong>{{ $pl->code }}</strong></div>
    @if ($ci)<div class="muted">Invoice: {{ $ci->code }}, {{ \Carbon\Carbon::parse($ci->ci_date)->format('d M Y') }}</div>@endif
@endsection
@section('body')
    <div class="grid">
        <div class="box"><div class="label">Buyer / Consignee</div><strong>{{ $buyer?->company_name ?: $buyer?->name }}</strong><br>{{ $buyer?->address }}@if ($buyer?->country)<br>{{ $buyer->country }}@endif</div>
        <div class="box"><div class="label">Shipment</div>
            Ref: {{ $shipment?->code }}<br>
            From: {{ $ports[$shipment?->loading_port_id ?? ''] ?? '-' }} &nbsp; To: {{ $ports[$shipment?->discharge_port_id ?? ''] ?? '-' }}<br>
            B/L or AWB: {{ $shipment?->bl_no ?: '-' }}
        </div>
    </div>
    <table>
        <thead><tr><th>Cartons</th><th class="r">Ctns</th><th>Style</th><th>Colour</th><th>Size ratio</th><th class="r">Pcs/Ctn</th><th class="r">Total pcs</th><th class="r">Net kg</th><th class="r">Gross kg</th><th>Size (cm)</th></tr></thead>
        <tbody>
        @php($pcs = 0)
        @foreach ($cartons as $c)
            @php($n = max(0, $c->carton_to - $c->carton_from + 1))
            @php($pcs += $n * $c->pcs_per_carton)
            <tr><td>{{ $c->carton_from }} - {{ $c->carton_to }}</td><td class="r">{{ $n }}</td><td>{{ $c->style_no ?: $c->product }}</td><td>{{ $c->color }}</td>
                <td>{{ \App\Support\Export::ratioLabel($c->size_ratio) ?: 'Solid' }}</td><td class="r">{{ $c->pcs_per_carton }}</td><td class="r">{{ number_format($n * $c->pcs_per_carton) }}</td>
                <td class="r">{{ number_format($n * $c->net_kg, 2) }}</td><td class="r">{{ number_format($n * $c->gross_kg, 2) }}</td><td>{{ $c->dims }}</td></tr>
        @endforeach
        </tbody>
        <tfoot><tr><td>Total</td><td class="r">{{ number_format($pl->total_cartons) }}</td><td colspan="4"></td><td class="r">{{ number_format($pcs) }}</td><td class="r">{{ number_format($pl->net_kg, 2) }}</td><td class="r">{{ number_format($pl->gross_kg, 2) }}</td><td>{{ number_format($pl->cbm, 3) }} CBM</td></tr></tfoot>
    </table>
@endsection
