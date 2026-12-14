@php $money = fn ($v) => number_format((float) $v, 2); @endphp

<table class="table table-sm table-bordered align-middle ratio">
    <thead>
        <tr class="head">
            <th>{{ __($heading) }}</th>
            <th class="num" style="width:110px">@lang('Qty')</th>
            <th class="num" style="width:150px">@lang('Sales')</th>
            <th class="num" style="width:150px">@lang('Cost')</th>
            <th class="num" style="width:150px">@lang('Profit')</th>
            <th class="num" style="width:110px">@lang('Margin')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $row)
            <tr>
                <td style="white-space: normal">{{ $row['name'] }}</td>
                <td class="num">{{ rtrim(rtrim(number_format($row['qty'], 2), '0'), '.') }}</td>
                <td class="num">{{ $money($row['sales']) }}</td>
                <td class="num">{{ $money($row['cost']) }}</td>
                <td class="num {{ $row['profit'] < 0 ? 'text-danger' : '' }}">{{ $money($row['profit']) }}</td>
                <td class="num">{{ $row['margin'] === null ? '—' : number_format($row['margin'], 1) . '%' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">@lang('Nothing sold in this period')</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="total">
            <th colspan="2" class="text-end">@lang('Total')</th>
            <th class="num">{{ $money($report['margin']['total']['sales']) }}</th>
            <th class="num">{{ $money($report['margin']['total']['cost']) }}</th>
            <th class="num">{{ $money($report['margin']['total']['profit']) }}</th>
            <th class="num">{{ $report['margin']['total']['margin'] === null ? '—' : number_format($report['margin']['total']['margin'], 1) . '%' }}</th>
        </tr>
    </tfoot>
</table>
