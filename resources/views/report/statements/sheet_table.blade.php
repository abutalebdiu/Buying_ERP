@php
    $money = fn ($v) => number_format((float) $v, 2);
    $showPrevious = (bool) $report['compare'];
@endphp

<table class="table table-sm table-bordered align-middle bs">
    <thead>
        <tr class="head">
            <th>@lang('Account')</th>
            <th class="num" style="width:180px">{{ date('d M Y', strtotime($report['as_at'])) }}</th>
            @if ($showPrevious)
                <th class="num" style="width:180px">{{ date('d M Y', strtotime($report['compare'])) }}</th>
            @endif
        </tr>
    </thead>
    <tbody>
        @foreach ($report['sections'] as $name => $section)
            <tr class="section">
                <th>{{ __($name) }}</th>
                <th class="num">{{ $money($section['total']) }}</th>
                @if ($showPrevious)<th class="num">{{ $money($section['previous']) }}</th>@endif
            </tr>

            @foreach ($section['groups'] as $groupName => $group)
                <tr class="group">
                    <td style="padding-left:20px">{{ __($groupName) }}</td>
                    <td class="num">{{ $money($group['total']) }}</td>
                    @if ($showPrevious)<td class="num">{{ $money($group['previous']) }}</td>@endif
                </tr>
                @foreach ($group['rows'] as $row)
                    <tr>
                        <td style="padding-left:40px">
                            <code>{{ $row['account']->code }}</code>
                            @include('report.inc.ledger_link', ['account' => $row['account'], 'to' => $report['as_at'],
                                'from' => \App\Lib\FinancialYears::openingDate() ?: '1970-01-01'])
                        </td>
                        <td class="num">{{ $money($row['amount']) }}</td>
                        @if ($showPrevious)<td class="num">{{ $money($row['previous']) }}</td>@endif
                    </tr>
                @endforeach
            @endforeach

            @if ($name === 'Equity')
                <tr>
                    <td style="padding-left:40px">
                        {{ __('Profit for the period') }}
                        <small class="text-muted d-block">@lang('not closed to Retained Earnings until the year end')</small>
                    </td>
                    <td class="num">{{ $money($section['profit']) }}</td>
                    @if ($showPrevious)<td class="num">{{ $money($section['profit_previous']) }}</td>@endif
                </tr>
            @endif
        @endforeach
    </tbody>
    <tfoot>
        <tr class="total">
            <th>@lang('Total Assets')</th>
            <th class="num">{{ $money($report['assets']) }}</th>
            @if ($showPrevious)<th class="num">{{ $money($report['previous']['assets'] ?? 0) }}</th>@endif
        </tr>
        <tr class="total">
            <th>@lang('Total Liabilities and Equity')</th>
            <th class="num">{{ $money($report['liabilities'] + $report['equity']) }}</th>
            @if ($showPrevious)
                <th class="num">{{ $money(($report['previous']['liabilities'] ?? 0) + ($report['previous']['equity'] ?? 0)) }}</th>
            @endif
        </tr>
        <tr class="total">
            <th>@lang('Difference')</th>
            <th class="num">{{ $money(abs($report['difference'])) }}</th>
            @if ($showPrevious)<th></th>@endif
        </tr>
    </tfoot>
</table>
