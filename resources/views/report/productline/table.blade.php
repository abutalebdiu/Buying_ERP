{{-- Product Purchase / Product Sales table: shared by the screen, the PDFs and the Excel/CSV files. --}}
@php
    $money = fn ($v) => number_format((float) $v, 2);
    $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.');
    $partyLabel = $side === 'purchase' ? __('Supplier') : __('Customer');
    $refLabel = $side === 'purchase' ? __('Purchase No') : __('Invoice No');
@endphp
<table class="table table-sm table-bordered align-middle rpt-table">
    <thead>
        <tr>
            <th style="width:40px">#</th>
            @unless ($by_product)
                <th>@lang('Date')</th>
                <th>{{ $refLabel }}</th>
                <th>{{ $partyLabel }}</th>
            @endunless
            <th>@lang('Product')</th>
            <th>@lang('Category')</th>
            <th>@lang('Brand')</th>
            @if ($by_product)<th class="text-end">@lang('Documents')</th>@endif
            <th class="text-end">@lang('Quantity')</th>
            <th class="text-end">{{ $by_product ? __('Average Price') : __('Unit Price') }}</th>
            <th class="text-end">@lang('Amount')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $i => $row)
            <tr>
                <td>{{ $i + 1 }}</td>
                @unless ($by_product)
                    <td>{{ $row['date'] ? \Carbon\Carbon::parse($row['date'])->format('d M Y') : '—' }}</td>
                    <td>{{ $row['ref'] ?? '—' }}</td>
                    <td>{{ $row['party'] ?? '—' }}</td>
                @endunless
                <td>{{ $row['product']?->name }}@if ($row['product']?->code) <small class="text-muted">({{ $row['product']->code }})</small>@endif</td>
                <td>{{ $row['product']?->category?->name ?? '—' }}</td>
                <td>{{ $row['product']?->brand?->name ?? '—' }}</td>
                @if ($by_product)<td class="text-end">{{ $row['docs'] }}</td>@endif
                <td class="text-end">{{ $qty($row['qty']) }} {{ $row['product']?->uom?->code }}</td>
                <td class="text-end">{{ number_format($row['price'], 4) }}</td>
                <td class="text-end">{{ $money($row['amount']) }}</td>
            </tr>
        @empty
            <tr><td colspan="{{ $by_product ? 8 : 10 }}" class="text-center text-muted py-4">@lang('Nothing in this period')</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="rpt-total">
            <th colspan="{{ $by_product ? 7 : 9 }}" class="text-end">@lang('Total')</th>
            <th class="text-end">{{ $money($total_amount) }}</th>
        </tr>
    </tfoot>
</table>
