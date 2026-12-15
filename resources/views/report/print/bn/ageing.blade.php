{{-- $layout is false for Excel and CSV, which want the table alone. --}}
@extends($layout ? 'report.print.layouts.app' : 'report.print.layouts.plain')

@section('title')
{{ __($data['title']) }}
@endsection

@section('content')
    <p>{{ __($data['title']) }} — @lang('as at') {{ date('d M Y', strtotime($data['report']['as_at'])) }}</p>
    @include('report.ageing.table', ['report' => $data['report']])

    <style>
        .num { text-align: right !important; white-space: nowrap; }
        .ageing .head th, .ageing tfoot th { background: #eee; }
    </style>
@endsection
