@extends('admin.commercial.print.layout')
@section('title', 'COMMERCIAL INVOICE')
@section('ref')
    <div><strong>{{ $ci->code }}</strong>@if (($ci->stage ?: 'draft') === 'draft') <span class="muted">(DRAFT)</span>@endif</div>
    <div class="muted">Date: {{ \Carbon\Carbon::parse($ci->ci_date)->format('d M Y') }}</div>
    @if ($exp)<div class="muted">EXP No.: {{ $exp->exp_no }}</div>@endif
@endsection
@section('body')
    <div class="grid">
        <div class="box"><div class="label">Buyer / Consignee</div><strong>{{ $buyer?->company_name ?: $buyer?->name }}</strong><br>{{ $buyer?->address }}@if ($buyer?->country)<br>{{ $buyer->country }}@endif</div>
        <div class="box"><div class="label">Shipment</div>
            Ref: {{ $shipment?->code }}<br>
            From: {{ $ports[$shipment?->loading_port_id ?? ''] ?? '-' }} &nbsp; To: {{ $ports[$shipment?->discharge_port_id ?? ''] ?? '-' }}@if ($shipment?->destination) ({{ $shipment->destination }})@endif<br>
            B/L or AWB: {{ $shipment?->bl_no ?: '-' }}@if ($shipment?->bl_date), {{ \Carbon\Carbon::parse($shipment->bl_date)->format('d M Y') }}@endif<br>
            Vessel / Flight: {{ collect([$shipment?->vessel, $shipment?->voyage])->filter()->implode(' / ') ?: '-' }}
        </div>
        <div class="box"><div class="label">Terms</div>
            Incoterm: {{ $incoterm ?: '-' }}<br>
            Currency: {{ $currency }}<br>
            @if ($lc)Export LC: {{ $lc->lc_no }}@if ($lc->issuing_bank), {{ $lc->issuing_bank }}@endif @elseif ($contract)Sales contract: {{ $contract->code }}, {{ \Carbon\Carbon::parse($contract->contract_on)->format('d M Y') }}@endif
        </div>
        <div class="box"><div class="label">Country of origin</div>Bangladesh</div>
    </div>
    <table>
        <thead><tr><th>#</th><th>Description of goods</th><th>HS Code</th><th class="r">Qty</th><th>Unit</th><th class="r">Unit Price ({{ $currency }})</th><th class="r">Amount ({{ $currency }})</th></tr></thead>
        <tbody>
        @foreach ($lines as $i => $l)
            <tr><td>{{ $i + 1 }}</td><td>{{ $l->description }}</td><td>{{ $l->hs }}</td><td class="r">{{ number_format($l->qty) }}</td><td>{{ $l->uom ?: 'PCS' }}</td>
                <td class="r">{{ number_format($l->unit_price, 4) }}</td><td class="r">{{ number_format($l->amount, 2) }}</td></tr>
        @endforeach
        </tbody>
        <tfoot><tr><td colspan="3">Total</td><td class="r">{{ number_format($lines->sum('qty')) }}</td><td></td><td></td><td class="r">{{ $currency }} {{ number_format($ci->total, 2) }}</td></tr></tfoot>
    </table>
    <div class="words">We certify that this invoice is true and correct and the goods are of Bangladesh origin.</div>
    @if ($ci->origin_statement && gs('rex_no'))
        @php
            // EU GSP statement on origin (Regulation 2015/2447, Annex 22-07). Criterion "W" + the HS heading
            // (first 4 digits) of each line: goods made in Bangladesh from non-originating materials.
            $criteria = $lines->pluck('hs')->filter()->map(fn ($h) => 'W ' . substr(preg_replace('/\D/', '', $h), 0, 4))->unique()->implode(', ');
        @endphp
        <div class="words" style="margin-top:8px">
            <strong>Statement on origin:</strong> The exporter {{ gs('site_name') }} (Number of Registered Exporter {{ gs('rex_no') }}) of the products covered by this document declares that, except where otherwise clearly indicated, these products are of Bangladesh preferential origin according to rules of origin of the Generalised System of Preferences of the European Union and that the origin criterion met is {{ $criteria ?: 'W' }}.
        </div>
    @endif
@endsection
