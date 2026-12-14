@php
    // PrintTrait hands everything over under $data.
    $from           = $data['from'] ?? '';
    $to             = $data['to'] ?? '';
    $account        = $data['account'] ?? null;
    $infoColumns    = $data['infoColumns'] ?? [];
    $incomeColumns  = $data['incomeColumns'] ?? [];
    $expenseColumns = $data['expenseColumns'] ?? [];
    $rows           = $data['rows'] ?? [];
    $totals         = $data['totals'] ?? ['income' => [], 'expense' => [], 'info' => [], 'income_sum' => 0, 'expense_sum' => 0];
    $opening        = $data['openingBalance'] ?? 0;
    $closing        = $data['closingBalance'] ?? 0;
    $span           = count($infoColumns) + count($incomeColumns) + count($expenseColumns) + 3;
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>{{ __('Cash Register') }}</title>
    <style>
        body    { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #222; }
        h3      { margin: 0 0 2px; font-size: 14px; text-align: center; }
        .sub    { color: #666; font-size: 9px; margin-bottom: 8px; text-align: center; }
        table   { border-collapse: collapse; width: 100%; }
        th, td  { border: 1px solid #999; padding: 2px 3px; }
        th      { background: #f1f1f1; text-align: center; font-size: 7px; }
        td      { vertical-align: top; }
        .num    { text-align: right; }
        .empty  { text-align: center; color: #777; padding: 12px; }
        .sumtbl { width: 45%; margin-left: auto; margin-top: 10px; }
        .note   { color: #666; font-size: 7px; margin-top: 6px; }
    </style>
</head>

<body>
    <h3>{{ __('Cash Register') }}</h3>

    <div class="sub">
        {{ gs('site_name') }}
        &nbsp;|&nbsp; {{ __('Date') }}: <strong>{{ $from }}</strong> {{ __('to') }} <strong>{{ $to }}</strong>
        @if ($account)
            &nbsp;|&nbsp; {{ __('Account') }}: <strong>{{ $account->title }}</strong>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th rowspan="2">{{ __('Date') }}</th>
                @if (count($infoColumns))
                    <th colspan="{{ count($infoColumns) }}">{{ __('For information') }}</th>
                @endif
                <th colspan="{{ count($incomeColumns) + 1 }}">{{ __('Income') }}</th>
                <th colspan="{{ count($expenseColumns) + 1 }}">{{ __('Expense') }}</th>
                <th rowspan="2">{{ __('Balance') }}</th>
            </tr>
            <tr>
                @foreach ($infoColumns as $name)
                    <th>{{ __($name) }}</th>
                @endforeach
                @foreach ($incomeColumns as $name)
                    <th>{{ __($name) }}</th>
                @endforeach
                <th>{{ __('Total In') }}</th>
                @foreach ($expenseColumns as $name)
                    <th>{{ __($name) }}</th>
                @endforeach
                <th>{{ __('Total Out') }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td colspan="{{ $span }}">{{ __('Opening Balance') }}</td>
                <td class="num">{{ number_format($opening, 2) }}</td>
            </tr>

            @forelse ($rows as $row)
                <tr>
                    <td>{{ date('d-m-Y', strtotime($row['date'])) }}</td>
                    @foreach ($infoColumns as $name)
                        <td class="num">{{ number_format($row['info'][$name] ?? 0, 2) }}</td>
                    @endforeach
                    @foreach ($incomeColumns as $name)
                        <td class="num">{{ number_format($row['income'][$name] ?? 0, 2) }}</td>
                    @endforeach
                    <td class="num">{{ number_format($row['income_sum'], 2) }}</td>
                    @foreach ($expenseColumns as $name)
                        <td class="num">{{ number_format($row['expense'][$name] ?? 0, 2) }}</td>
                    @endforeach
                    <td class="num">{{ number_format($row['expense_sum'], 2) }}</td>
                    <td class="num">{{ number_format($row['balance'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="{{ $span + 1 }}">{{ __('No money moved in this period.') }}</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th>{{ __('Total') }}</th>
                @foreach ($infoColumns as $name)
                    <th class="num">{{ number_format($totals['info'][$name] ?? 0, 2) }}</th>
                @endforeach
                @foreach ($incomeColumns as $name)
                    <th class="num">{{ number_format($totals['income'][$name] ?? 0, 2) }}</th>
                @endforeach
                <th class="num">{{ number_format($totals['income_sum'], 2) }}</th>
                @foreach ($expenseColumns as $name)
                    <th class="num">{{ number_format($totals['expense'][$name] ?? 0, 2) }}</th>
                @endforeach
                <th class="num">{{ number_format($totals['expense_sum'], 2) }}</th>
                <th class="num">{{ number_format($closing, 2) }}</th>
            </tr>
        </tfoot>
    </table>

    @if (count($infoColumns))
        <p class="note">
            {{ __('Sales Value is what was invoiced, not what was collected. It is shown for context and is not part of the income total or the balance.') }}
        </p>
    @endif

    <table class="sumtbl">
        <tr>
            <td>{{ __('Opening Balance') }}</td>
            <td class="num">{{ number_format($opening, 2) }}</td>
        </tr>
        <tr>
            <td>{{ __('Total Income') }}</td>
            <td class="num">+ {{ number_format($totals['income_sum'], 2) }}</td>
        </tr>
        <tr>
            <td>{{ __('Total Expense') }}</td>
            <td class="num">- {{ number_format($totals['expense_sum'], 2) }}</td>
        </tr>
        <tr>
            <th>{{ __('Closing Balance') }}</th>
            <th class="num">{{ number_format($closing, 2) }}</th>
        </tr>
    </table>

    @include('report.inc.printed_by')
</body>

</html>
