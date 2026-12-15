{{-- $layout is false for Excel and CSV, which want the tables alone. --}}
@extends($layout ? 'report.print.layouts.app' : 'report.print.layouts.plain')

@section('title')
Profit &amp; Loss Report
@endsection

@section('content')
    @include('report.profitloss.statement', ['report' => $data['report']])

    <h3 style="margin: 14px 0 6px">@lang('Profit By Products')</h3>
    @include('report.profitloss.breakdown', ['rows' => $data['report']['products'], 'heading' => 'Product'])

    @foreach ($data['report']['warnings'] as $warning)
        <p>* {{ $warning }}</p>
    @endforeach

    <style>
        .pl .num, .num { text-align: right !important; }
        .pl .head th, .pl .total th { background: #eee; }
    </style>
@endsection
