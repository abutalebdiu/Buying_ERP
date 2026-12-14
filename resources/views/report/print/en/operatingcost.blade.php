{{-- $layout is false for Excel and CSV, which want the table alone. --}}
@extends($layout ? 'report.print.layouts.app' : 'report.operatingcost.plain')

@section('title')
Operating Cost
@endsection

@section('content')
    @include('report.operatingcost.table', ['report' => $data['report']])

    <style>
        .oc .num, .num { text-align: right !important; white-space: nowrap; }
        .oc .head th, .oc tfoot th { background: #eee; }
    </style>
@endsection
