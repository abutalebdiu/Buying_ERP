@extends($layout ? 'report.print.layouts.app' : 'report.print.layouts.plain')

@section('title')
@lang('Customer & Supplier Report')
@endsection
@section('content')
    @include('report.customersupplier.table', $data)
@endsection
