@extends($layout ? 'report.print.layouts.app' : 'report.print.layouts.plain')

@section('title')
@lang('Stock Report')
@endsection
@section('content')
    @include('report.stockreport.table', ['rows' => $data['rows'], 'total_value' => $data['total_value']])
@endsection
