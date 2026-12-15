@extends($layout ? 'report.print.layouts.app' : 'report.print.layouts.plain')

@section('title')
Purchase &amp; Sale Summary
@endsection
@section('content')
    @include('report.purchasesell.table', $data + ['fmt' => fn ($v) => $layout ? number_format((float) $v, 2) : round((float) $v, 2)])
@endsection
