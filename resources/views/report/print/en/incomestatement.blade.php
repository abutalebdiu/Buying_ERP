{{-- $layout is false for Excel and CSV, which want the table alone. --}}
@extends($layout ? 'report.print.layouts.app' : 'report.print.layouts.plain')

@section('title')
Income Statement
@endsection

@section('content')
    @include('report.statements.income_table', ['report' => $data['report']])

    <p>* @lang('Profit &amp; Loss report, worked out from the source tables:')
        {{ number_format($data['legacy']['net'], 2) }}
        @if ($data['agrees']) (@lang('agrees')) @else (@lang('DOES NOT AGREE')) @endif
    </p>

    <style>
        .is .num, .num { text-align: right !important; white-space: nowrap; }
        .is .head th, .is .section th, .is .subtotal th, .is tfoot th { background: #eee; }
    </style>
@endsection
