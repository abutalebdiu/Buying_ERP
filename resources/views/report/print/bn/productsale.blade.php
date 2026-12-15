@extends($layout ? 'report.print.layouts.app' : 'report.print.layouts.plain')

@section('title')
@lang('Product Sales Report')
@endsection
@section('content')
    @include('report.productline.table', $data)
@endsection
