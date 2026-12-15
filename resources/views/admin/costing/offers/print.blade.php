@extends('admin.commercial.print.layout')
@section('title', 'PRICE OFFER')
@section('ref')
    <div><strong>{{ $offer->qid ?: '#' . $offer->id }}</strong></div>
    @if ($offer->date)<div class="muted">Date: {{ \Carbon\Carbon::parse($offer->date)->format('d M Y') }}</div>@endif
    @if ($offer->valid_until)<div class="muted">Valid until: {{ \Carbon\Carbon::parse($offer->valid_until)->format('d M Y') }}</div>@endif
    @unless ($final)<div style="color:#b42318;font-weight:700;margin-top:4px">DRAFT - NOT APPROVED</div>@endunless
@endsection
@section('body')
    <div class="grid">
        <div class="box"><div class="label">To</div><strong>{{ $buyer?->company_name ?: $buyer?->name }}</strong>@if ($buyer?->address)<br>{{ $buyer->address }}@endif @if ($buyer?->country)<br>{{ $buyer->country }}@endif</div>
        <div class="box"><div class="label">Terms</div>
            Incoterm: {{ $incoterm ?: '-' }}<br>
            Payment: {{ $term ?: '-' }}<br>
            Currency: {{ $currency }}
        </div>
    </div>
    <table>
        <thead><tr><th>#</th><th>Style / Description</th><th>HS Code</th><th class="r">Qty</th><th>Unit</th><th class="r">Unit Price ({{ $currency }})</th><th class="r">Amount ({{ $currency }})</th></tr></thead>
        <tbody>
        @php($sum = 0)
        @foreach ($lines as $i => $l)
            @php($amount = round((float) $l->qty * (float) $l->price, 2))
            @php($sum += $amount)
            <tr><td>{{ $i + 1 }}</td><td>{{ $l->style_no ?: $l->name }}@if ($l->style_no && $l->name)<br><span class="muted">{{ $l->name }}</span>@endif @if ($l->note)<br><span class="muted">{{ $l->note }}</span>@endif</td>
                <td>{{ $l->hs }}</td><td class="r">{{ rtrim(rtrim(number_format((float) $l->qty, 3), '0'), '.') }}</td><td>{{ $l->uom }}</td>
                <td class="r">{{ number_format((float) $l->price, 4) }}</td><td class="r">{{ number_format($amount, 2) }}</td></tr>
        @endforeach
        </tbody>
        <tfoot><tr><td colspan="3">Total</td><td class="r">{{ rtrim(rtrim(number_format((float) $lines->sum('qty'), 3), '0'), '.') }}</td><td></td><td></td><td class="r">{{ $currency }} {{ number_format($sum, 2) }}</td></tr></tfoot>
    </table>
    @if ($offer->note)<div class="box" style="margin-top:12px;white-space:pre-line"><div class="label">Terms and remarks</div>{{ $offer->note }}</div>@endif
    <div class="muted" style="margin-top:10px">Prices are valid until the date above and subject to final order confirmation.</div>
@endsection
