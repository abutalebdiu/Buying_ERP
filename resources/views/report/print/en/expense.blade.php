{{-- $layout is false for Excel and CSV, which want the tables alone. --}}
@extends($layout ? 'report.print.layouts.app' : 'report.print.layouts.plain')

@section('title')
Expense Report
@endsection

@section('content')
    @if ($layout)
        <p>{{ date('d M Y', strtotime($data['report']['from'])) }} - {{ date('d M Y', strtotime($data['report']['to'])) }}</p>
    @endif

    @include('report.expensereport.table', ['report' => $data['report']])

    @if ($layout)
        <style>
            table { border-collapse: collapse; width: 100%; margin-bottom: 12px; }
            th, td { border: 1px solid #999; padding: 3px 4px; }
            .num { text-align: right !important; white-space: nowrap; }
            .head th, tfoot th { background: #eee; }
        </style>
    @endif
@endsection
