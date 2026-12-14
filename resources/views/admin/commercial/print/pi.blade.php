@extends('admin.commercial.print.layout')
@section('title', 'PROFORMA INVOICE')
@section('ref')
    <div><strong>{{ $pi->code }}</strong></div>
    <div class="muted">Date: {{ \Carbon\Carbon::parse($pi->pi_date)->format('d M Y') }}</div>
    @if ($pi->valid_until)<div class="muted">Valid until: {{ \Carbon\Carbon::parse($pi->valid_until)->format('d M Y') }}</div>@endif
@endsection
@section('body')
    <div class="grid">
        <div class="box"><div class="label">Buyer</div><strong>{{ $buyer?->company_name ?: $buyer?->name }}</strong><br>{{ $buyer?->address }}@if ($buyer?->country)<br>{{ $buyer->country }}@endif</div>
        <div class="box"><div class="label">Terms</div>
            Order: {{ $order?->oid }}<br>
            Incoterm: {{ $incoterm ?: '-' }}<br>
            Payment: {{ $term ?: '-' }}<br>
            Currency: {{ $currency }}
        </div>
    </div>
    <table>
        <thead><tr><th>#</th><th>Style / Description</th><th>Colour</th><th>HS Code</th><th class="r">Qty (pcs)</th><th class="r">Unit Price ({{ $currency }})</th><th class="r">Amount ({{ $currency }})</th></tr></thead>
        <tbody>
        @php($sum = 0)
        @foreach ($lines as $i => $l)
            @php($amount = round((float) $l->qty * (float) $l->price, 2))
            @php($sum += $amount)
            <tr><td>{{ $i + 1 }}</td><td>{{ $l->style_no ?: $l->name }}@if ($l->style_no && $l->name)<br><span class="muted">{{ $l->name }}</span>@endif</td><td>{{ $l->color }}</td><td>{{ $l->hs }}</td>
                <td class="r">{{ number_format($l->qty) }}</td><td class="r">{{ number_format($l->price, 4) }}</td><td class="r">{{ number_format($amount, 2) }}</td></tr>
        @endforeach
        </tbody>
        <tfoot><tr><td colspan="4">Total</td><td class="r">{{ number_format($lines->sum('qty')) }}</td><td></td><td class="r">{{ $currency }} {{ number_format($pi->total ?: $sum, 2) }}</td></tr></tfoot>
    </table>
    @if ($pi->remarks)<div class="box" style="margin-top:12px"><div class="label">Remarks</div>{{ $pi->remarks }}</div>@endif
@endsection
