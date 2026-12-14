@php
    $money = fn ($v) => number_format((float) $v, 2);
    $previous = $report['previous'] ?? null;
    $line = function ($label, $value, $prev, $indent = 0, $class = '') use ($money, $previous) {
        return ['label' => $label, 'value' => $value, 'prev' => $prev, 'indent' => $indent, 'class' => $class];
    };
@endphp

<table class="table table-sm table-bordered align-middle is">
    <thead>
        <tr class="head">
            <th>@lang('Account')</th>
            <th class="num" style="width:170px">
                {{ date('d M Y', strtotime($report['from'])) }} — {{ date('d M Y', strtotime($report['to'])) }}
            </th>
            @if ($previous)
                <th class="num" style="width:170px">
                    {{ date('d M Y', strtotime($previous['from'])) }} — {{ date('d M Y', strtotime($previous['to'])) }}
                </th>
            @endif
        </tr>
    </thead>
    <tbody>
        @foreach ([
            ['Revenue', \App\Lib\FinancialStatements::REVENUE, 'revenue'],
            ['Cost of Goods Sold', \App\Lib\FinancialStatements::COGS, 'cogs'],
        ] as [$heading, $bucket, $key])
            <tr class="section">
                <th>{{ __($heading) }}</th>
                <th class="num">{{ $money($report[$key]) }}</th>
                @if ($previous)<th class="num">{{ $money($previous[$key]) }}</th>@endif
            </tr>
            @foreach ($report['lines'][$bucket] as $row)
                <tr>
                    <td style="padding-left:28px"><code>{{ $row['account']->code }}</code> @include('report.inc.ledger_link', ['account' => $row['account'], 'from' => $report['from'], 'to' => $report['to']])</td>
                    <td class="num">{{ $money($row['amount']) }}</td>
                    @if ($previous)
                        <td class="num">{{ $money(collect($previous['lines'][$bucket])->firstWhere('account.id', $row['account']->id)['amount'] ?? 0) }}</td>
                    @endif
                </tr>
            @endforeach
        @endforeach

        <tr class="subtotal">
            <th>@lang('GROSS PROFIT')</th>
            <th class="num">{{ $money($report['gross_profit']) }}</th>
            @if ($previous)<th class="num">{{ $money($previous['gross_profit']) }}</th>@endif
        </tr>

        <tr class="section">
            <th>@lang('Operating Expenses')</th>
            <th class="num">{{ $money($report['operating_cost']) }}</th>
            @if ($previous)<th class="num">{{ $money($previous['operating_cost']) }}</th>@endif
        </tr>
        @foreach ($report['lines'][\App\Lib\FinancialStatements::OPERATING] as $row)
            <tr>
                <td style="padding-left:28px"><code>{{ $row['account']->code }}</code> @include('report.inc.ledger_link', ['account' => $row['account'], 'from' => $report['from'], 'to' => $report['to']])</td>
                <td class="num">{{ $money($row['amount']) }}</td>
                @if ($previous)
                    <td class="num">{{ $money(collect($previous['lines'][\App\Lib\FinancialStatements::OPERATING])->firstWhere('account.id', $row['account']->id)['amount'] ?? 0) }}</td>
                @endif
            </tr>
        @endforeach

        <tr class="subtotal">
            <th>@lang('OPERATING PROFIT')</th>
            <th class="num">{{ $money($report['operating_profit']) }}</th>
            @if ($previous)<th class="num">{{ $money($previous['operating_profit']) }}</th>@endif
        </tr>

        @foreach ([
            ['Other Income', \App\Lib\FinancialStatements::OTHER_INCOME, 'other_income'],
            ['Non-operating Costs', \App\Lib\FinancialStatements::NON_OPERATING, 'non_operating'],
        ] as [$heading, $bucket, $key])
            <tr class="section">
                <th>{{ __($heading) }}</th>
                <th class="num">{{ $money($report[$key]) }}</th>
                @if ($previous)<th class="num">{{ $money($previous[$key]) }}</th>@endif
            </tr>
            @foreach ($report['lines'][$bucket] as $row)
                <tr>
                    <td style="padding-left:28px"><code>{{ $row['account']->code }}</code> @include('report.inc.ledger_link', ['account' => $row['account'], 'from' => $report['from'], 'to' => $report['to']])</td>
                    <td class="num">{{ $money($row['amount']) }}</td>
                    @if ($previous)
                        <td class="num">{{ $money(collect($previous['lines'][$bucket])->firstWhere('account.id', $row['account']->id)['amount'] ?? 0) }}</td>
                    @endif
                </tr>
            @endforeach
        @endforeach
    </tbody>
    <tfoot>
        <tr class="total">
            <th>@lang('NET PROFIT BEFORE TAX')</th>
            <th class="num">{{ $money($report['net_profit']) }}</th>
            @if ($previous)<th class="num">{{ $money($previous['net_profit']) }}</th>@endif
        </tr>
    </tfoot>
</table>
