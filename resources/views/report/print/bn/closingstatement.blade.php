{{-- $layout is false for Excel and CSV, which want the tables alone. --}}
@extends($layout ? 'report.print.layouts.app' : 'report.print.layouts.plain')

@section('title')
Closing Statement
@endsection

@section('content')
    <h3 style="margin: 10px 0 4px">@lang('Income Statement')</h3>
    @include('report.statements.income_table', ['report' => $data['report']['income']])

    <h3 style="margin: 14px 0 4px">@lang('Balance Sheet')</h3>
    @include('report.statements.sheet_table', ['report' => $data['report']['sheet']])

    <h3 style="margin: 14px 0 4px">@lang('Trial Balance')</h3>
    @include('report.trialbalance.table', ['report' => $data['report']['trial']])

    <h3 style="margin: 14px 0 4px">@lang('The closing entry')</h3>
    <table class="tb">
        <thead>
            <tr class="head">
                <th>@lang('Code')</th><th>@lang('Account')</th>
                <th class="num">@lang('Debit')</th><th class="num">@lang('Credit')</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data['report']['preview']['lines'] as $line)
                <tr>
                    <td>{{ $line['code'] }}</td>
                    <td>{{ $line['name'] }}</td>
                    <td class="num">{{ $line['debit'] > 0 ? number_format($line['debit'], 2) : '' }}</td>
                    <td class="num">{{ $line['credit'] > 0 ? number_format($line['credit'], 2) : '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <style>
        .num { text-align: right !important; white-space: nowrap; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #999; padding: 3px 5px; font-size: 11px; }
        .head th, tfoot th, .section th, .total th { background: #eee; }
    </style>
@endsection
