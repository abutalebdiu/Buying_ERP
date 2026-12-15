{{-- The Purchase & Sale figures, shared by the screen, the PDF and Excel. Expects: $purchase, $sale, $ordersAreSales, $fmt --}}
@php
    $rows = [
        ['Total (with VAT)', 'total'], ['VAT in it', 'vat'], ['Discount given', 'discount'],
        ['Returns', 'returns'], ['Net (total less returns)', 'net'], ['Paid / collected in this period', 'paid'],
    ];
@endphp
<table class="table table-sm table-bordered rpt">
    <thead>
        <tr><th>@lang('Item')</th><th class="num text-end">@lang('Purchases')</th><th class="num text-end">@lang('Sales')</th></tr>
    </thead>
    <tbody>
        @foreach ($rows as [$label, $key])
            <tr><td>{{ __($label) }}</td><td class="num text-end">{{ $fmt($purchase[$key]) }}</td><td class="num text-end">{{ $fmt($sale[$key]) }}</td></tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr class="total"><th>@lang('Left to pay / left to collect')</th><th class="num text-end">{{ $fmt($purchase['due']) }}</th><th class="num text-end">{{ $fmt($sale['due']) }}</th></tr>
        <tr class="total"><th>@lang('Net sales less net purchases')</th><th colspan="2" class="num text-end">{{ $fmt($sale['net'] - $purchase['net']) }}</th></tr>
    </tfoot>
</table>
