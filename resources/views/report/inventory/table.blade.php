@php $money = fn ($v) => number_format((float) $v, 2); @endphp

<table class="table table-sm table-bordered align-middle inv">
    <thead>
        <tr class="head">
            <th style="width:110px">@lang('Code')</th>
            <th>@lang('Product')</th>
            <th class="num" style="width:110px">@lang('On Hand')</th>
            <th class="num" style="width:130px">@lang('Unit Cost')</th>
            <th class="num" style="width:150px">@lang('Value (FIFO)')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['rows'] as $row)
            <tr>
                <td><code>{{ $row['product']->code }}</code></td>
                <td style="white-space: normal">{{ $row['product']->name }}</td>
                <td class="num">{{ rtrim(rtrim(number_format($row['qty'], 2), '0'), '.') }}</td>
                <td class="num">{{ $money($row['unit']) }}</td>
                <td class="num">{{ $money($row['value']) }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-4">@lang('Nothing on hand')</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="total">
            <th colspan="4" class="text-end">@lang('Stock value at FIFO')</th>
            <th class="num">{{ $money($report['stock']) }}</th>
        </tr>
        <tr class="total">
            <th colspan="4" class="text-end">@lang('Inventory account in the books')</th>
            <th class="num">{{ $money($report['ledger']) }}</th>
        </tr>
        <tr class="total">
            <th colspan="4" class="text-end">@lang('Difference')</th>
            <th class="num">{{ $money(abs($report['difference'])) }}</th>
        </tr>
    </tfoot>
</table>
