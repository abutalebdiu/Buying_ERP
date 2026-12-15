{{-- Stock Report table: shared by the screen, the PDFs and the Excel/CSV files. --}}
@php
    $money = fn ($v) => number_format((float) $v, 2);
    $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.');
@endphp
<table class="table table-sm table-bordered align-middle rpt-table">
    <thead>
        <tr>
            <th style="width:40px">#</th>
            <th>@lang('Product')</th>
            <th>@lang('Category')</th>
            <th>@lang('Brand')</th>
            <th class="text-end">@lang('Quantity')</th>
            <th>@lang('Unit')</th>
            <th class="text-end">@lang('Unit Cost')</th>
            <th class="text-end">@lang('Stock Value')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $i => $row)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $row['product']->name }}@if ($row['product']->code) <small class="text-muted">({{ $row['product']->code }})</small>@endif</td>
                <td>{{ $row['product']->category?->name ?? '—' }}</td>
                <td>{{ $row['product']->brand?->name ?? '—' }}</td>
                <td class="text-end {{ $row['qty'] < 0 ? 'text-danger' : '' }}">{{ $qty($row['qty']) }}</td>
                <td>{{ $row['product']->uom?->code ?? '' }}</td>
                <td class="text-end">{{ number_format($row['unit'], 4) }}</td>
                <td class="text-end">{{ $money($row['value']) }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted py-4">@lang('No stock on hand on this date')</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="rpt-total">
            <th colspan="7" class="text-end">@lang('Total stock value') ({{ $rows->count() }} @lang('products'))</th>
            <th class="text-end">{{ $money($total_value) }}</th>
        </tr>
    </tfoot>
</table>
