{{-- $layout is false for Excel and CSV, which want the table alone. --}}
@extends($layout ? 'report.print.layouts.app' : 'report.generalledger.plain')

@section('title')
General Ledger
@endsection

@section('content')
    <p>{{ $data['report']['account']->code }} {{ $data['report']['account']->name }}</p>
    @include('report.generalledger.table', ['report' => $data['report']])

    <style>
        .num { text-align: right !important; white-space: nowrap; }
        .gl .head th, .gl tfoot th { background: #eee; }
    </style>
@endsection
