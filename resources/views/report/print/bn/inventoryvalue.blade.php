{{-- $layout is false for Excel and CSV, which want the table alone. --}}
@extends($layout ? 'report.print.layouts.app' : 'report.print.layouts.plain')

@section('title')
Inventory Valuation
@endsection

@section('content')
    @include('report.inventory.table', ['report' => $data['report']])

    <style>
        .inv .num, .num { text-align: right !important; white-space: nowrap; }
        .inv .head th, .inv tfoot th { background: #eee; }
    </style>
@endsection
