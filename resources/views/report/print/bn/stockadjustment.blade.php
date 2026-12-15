@extends($layout ? 'report.print.layouts.app' : 'report.print.layouts.plain')

@section('title')
@lang('Stock Adjustment Report')
@endsection
@section('content')
    @include('report.stockadjustment.table', $data)
@endsection
