{{-- $layout is false for Excel and CSV, which want the table alone. --}}
@extends($layout ? 'report.print.layouts.app' : 'report.print.layouts.plain')

@section('title')
Balance Sheet
@endsection

@section('content')
    @include('report.statements.sheet_table', ['report' => $data['report']])

    @unless ($data['report']['balanced'])
        <p>* @lang('The two sides do not meet — the difference is')
            {{ number_format(abs($data['report']['difference']), 2) }}.</p>
    @endunless

    <style>
        .bs .num, .num { text-align: right !important; white-space: nowrap; }
        .bs .head th, .bs .section th, .bs tfoot th { background: #eee; }
        .bs tr.group td { background: #f6f6f6; font-weight: bold; }
    </style>
@endsection
