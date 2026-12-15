{{-- $layout is false for Excel and CSV, which want the tables alone. --}}
@extends($layout ? 'report.print.layouts.app' : 'report.print.layouts.plain')

@section('title')
Financial Ratios
@endsection

@section('content')
    @include('report.ratios.table', ['report' => $data['report']])

    <h3 style="margin: 14px 0 6px">@lang('Profit By Product')</h3>
    @include('report.ratios.margin', ['report' => $data['report'],
        'rows' => $data['report']['margin']['products'], 'heading' => 'Product'])

    <style>
        .ratio .num, .num { text-align: right !important; white-space: nowrap; }
        .ratio .head th, .ratio tfoot th { background: #eee; }
    </style>
@endsection
