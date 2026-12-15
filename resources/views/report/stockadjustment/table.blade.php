{{-- Stock Adjustment Report table: shared by the screen, the PDFs and the Excel/CSV files. --}}
@php
    $money = fn ($v) => number_format((float) $v, 2);
    $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.');
@endphp
<table class="table table-sm table-bordered align-middle rpt-table">
    <thead>
        <tr>
            <th style="width:40px">#</th>
            <th>@lang('Date')</th>
            <th>@lang('Product')</th>
            <th>@lang('Type')</th>
            <th class="text-end">@lang('Quantity')</th>
            <th class="text-end">@lang('Value')</th>
            <th>@lang('Reason')</th>
            <th>@lang('Entered By')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $i => $row)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $row['date']?->format('d M Y') }}</td>
                <td>{{ $row['product']?->name }}@if ($row['product']?->code) <small class="text-muted">({{ $row['product']->code }})</small>@endif</td>
                <td>{{ __($row['kind']) }}</td>
                <td class="text-end">{{ $qty($row['qty']) }} {{ $row['product']?->uom?->code }}</td>
                <td class="text-end {{ $row['value'] < 0 ? 'text-danger' : '' }}">{{ $money($row['value']) }}</td>
                <td>{{ $row['note'] ?: '—' }}</td>
                <td>{{ $row['by'] ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted py-4">@lang('No stock adjustments or damages in this period')</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="rpt-total">
            <th colspan="5" class="text-end">@lang('Value added')</th>
            <th class="text-end">{{ $money($added_value) }}</th>
            <th colspan="2"></th>
        </tr>
        <tr class="rpt-total">
            <th colspan="5" class="text-end">@lang('Value removed (adjustments and damages)')</th>
            <th class="text-end">{{ $money($removed_value) }}</th>
            <th colspan="2"></th>
        </tr>
        <tr class="rpt-total">
            <th colspan="5" class="text-end">@lang('Net change in stock value')</th>
            <th class="text-end">{{ $money($added_value + $removed_value) }}</th>
            <th colspan="2"></th>
        </tr>
    </tfoot>
</table>
