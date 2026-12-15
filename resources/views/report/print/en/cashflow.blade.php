{{-- $layout is false for Excel and CSV, which want the table alone. --}}
@extends($layout ? 'report.print.layouts.app' : 'report.print.layouts.plain')

@section('title')
Cash Flow Statement
@endsection

@section('content')
    @include('report.cashflow.table', ['report' => $data['report']])

    <style>
        .num { text-align: right !important; white-space: nowrap; }
        .cf .head th, .cf tfoot th { background: #eee; }
    </style>
@endsection
