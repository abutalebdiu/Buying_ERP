{{-- $layout is false for Excel and CSV, which want the table alone. --}}
@extends($layout ? 'report.print.layouts.app' : 'report.print.layouts.plain')

@section('title')
Trial Balance
@endsection

@section('content')
    <p style="margin: 0 0 8px">
        @lang('For') {{ date('d M Y', strtotime($data['report']['from'])) }}
        @lang('to') {{ date('d M Y', strtotime($data['report']['to'])) }}
    </p>

    @include('report.trialbalance.table', ['report' => $data['report']])

    @unless ($data['report']['balanced'])
        <p>* @lang('These books do not balance — the difference is')
            {{ number_format(abs($data['report']['difference']), 2) }}.</p>
    @endunless

    <style>
        .tb .num, .num { text-align: right !important; white-space: nowrap; }
        .tb .head th, .tb .total th, .tb tfoot th { background: #eee; }
        .tb tr.group td { background: #f6f6f6; font-weight: bold; }
    </style>
@endsection
