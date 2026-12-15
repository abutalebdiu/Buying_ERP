@extends($layout ? 'report.print.layouts.app' : 'report.print.layouts.plain')

@section('title')
@lang('Party Register')
@endsection
@section('content')
    @include('report.registerreport.table', $data)
@endsection
