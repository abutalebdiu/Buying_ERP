@php $money = fn ($v) => (float) $v == 0.0 ? '' : number_format((float) $v, 2); @endphp

<table class="table table-sm table-bordered align-middle tb">
    <thead>
        <tr class="head">
            <th rowspan="2" style="width:80px">@lang('Code')</th>
            <th rowspan="2">@lang('Account')</th>
            <th colspan="2" class="text-center">@lang('Opening')</th>
            <th colspan="2" class="text-center">@lang('This Period')</th>
            <th colspan="2" class="text-center">@lang('Closing')</th>
        </tr>
        <tr class="head">
            <th class="num">@lang('Debit')</th>
            <th class="num">@lang('Credit')</th>
            <th class="num">@lang('Debit')</th>
            <th class="num">@lang('Credit')</th>
            <th class="num">@lang('Debit')</th>
            <th class="num">@lang('Credit')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['rows'] as $row)
            @php $account = $row['account']; @endphp
            <tr class="{{ $account->is_group ? 'group' : '' }}">
                <td><code>{{ $account->code }}</code></td>
                <td style="padding-left: {{ 8 + $account->depth * 18 }}px; white-space: normal">
                    @include('report.inc.ledger_link', ['account' => $account, 'from' => $report['from'], 'to' => $report['to']])
                    @unless ($account->is_group)
                        <small class="text-muted d-block">{{ __($account->subtype ?: $account->type) }}</small>
                    @endunless
                </td>
                <td class="num">{{ $money($row['opening_debit']) }}</td>
                <td class="num">{{ $money($row['opening_credit']) }}</td>
                <td class="num">{{ $money($row['debit']) }}</td>
                <td class="num">{{ $money($row['credit']) }}</td>
                <td class="num">{{ $money($row['closing_debit']) }}</td>
                <td class="num">{{ $money($row['closing_credit']) }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted py-4">@lang('Nothing has been posted in this period')</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="total">
            <th colspan="2" class="text-end">@lang('Total')</th>
            <th class="num">{{ number_format($report['totals']['opening_debit'], 2) }}</th>
            <th class="num">{{ number_format($report['totals']['opening_credit'], 2) }}</th>
            <th class="num">{{ number_format($report['totals']['debit'], 2) }}</th>
            <th class="num">{{ number_format($report['totals']['credit'], 2) }}</th>
            <th class="num">{{ number_format($report['totals']['closing_debit'], 2) }}</th>
            <th class="num">{{ number_format($report['totals']['closing_credit'], 2) }}</th>
        </tr>
        <tr class="total">
            <th colspan="6" class="text-end">@lang('Difference')</th>
            <th colspan="2" class="num">{{ number_format(abs($report['difference']), 2) }}</th>
        </tr>
    </tfoot>
</table>
