{{-- A scheduled report email. Plain HTML with inline styles so mail apps show it the same way. --}}
@php
    use App\Support\Board;
    $m = fn ($v) => Board::money($v);
    $date = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d M Y') : '—';
    $th = 'style="text-align:left;padding:6px 8px;background:#f1f5f9;border-bottom:1px solid #e2e8f0;font-size:12px;color:#475569"';
    $thr = 'style="text-align:right;padding:6px 8px;background:#f1f5f9;border-bottom:1px solid #e2e8f0;font-size:12px;color:#475569"';
    $td = 'style="padding:6px 8px;border-bottom:1px solid #f1f5f9;font-size:13px"';
    $tdr = 'style="padding:6px 8px;border-bottom:1px solid #f1f5f9;font-size:13px;text-align:right"';
    $h = 'style="font-size:15px;margin:22px 0 8px;color:#0f172a"';
    $none = 'style="color:#64748b;font-size:13px;margin:4px 0"';
@endphp
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>{{ $title }}</title></head>
<body style="margin:0;background:#f8fafc;font-family:Segoe UI,Arial,sans-serif;color:#0f172a">
<div style="max-width:720px;margin:0 auto;padding:20px">
    <div style="background:#1e293b;color:#fff;padding:16px 20px;border-radius:8px 8px 0 0">
        <div style="font-size:12px;opacity:.75">{{ $site }}</div>
        <div style="font-size:18px;font-weight:600">{{ $title }}</div>
        <div style="font-size:12px;opacity:.75">{{ now()->format('d M Y, h:i A') }} · @lang('Money in BDT unless shown')</div>
    </div>
    <div style="background:#fff;padding:8px 20px 20px;border:1px solid #e2e8f0;border-top:0;border-radius:0 0 8px 8px">

    @if ($code === 'management')
        @php $c = $d['cards']; @endphp
        <h3 {!! $h !!}>@lang('This month')</h3>
        <table width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse">
            <tr><td {!! $td !!}>@lang('Orders confirmed')</td><td {!! $tdr !!}>{{ $c['orders']['n'] }} · {{ $m($c['orders']['bdt']) }}</td></tr>
            <tr><td {!! $td !!}>@lang('Goods shipped')</td><td {!! $tdr !!}>{{ $c['shipped']['n'] }} · {{ $m($c['shipped']['bdt']) }}</td></tr>
            <tr><td {!! $td !!}>@lang('Commission received')</td><td {!! $tdr !!}>{{ $m($c['received']['commission']) }}</td></tr>
            <tr><td {!! $td !!}>@lang('Export money received')</td><td {!! $tdr !!}>{{ $m($c['received']['export']) }}</td></tr>
            <tr><td {!! $td !!}>@lang('Money to receive (overdue)')</td><td {!! $tdr !!}>{{ $m($c['receivable']['bdt']) }} ({{ $m($c['receivable']['overdue_bdt']) }})</td></tr>
            <tr><td {!! $td !!}>@lang('Cash and bank now')</td><td {!! $tdr !!}>{{ $m($c['cash']['bdt']) }}</td></tr>
            <tr><td {!! $td !!}>@lang('Shipments due in 14 days / past ETD')</td><td {!! $tdr !!}>{{ $c['due']['n'] }} / {{ $c['due']['late'] }}</td></tr>
        </table>
        <h3 {!! $h !!}>@lang('Targets against actual')</h3>
        @if (empty($d['kpis']))<p {!! $none !!}>@lang('No targets set.')</p>
        @else
            <table width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse">
                <tr><th {!! $th !!}>@lang('Measure')</th><th {!! $th !!}>@lang('Period')</th><th {!! $thr !!}>@lang('Target')</th><th {!! $thr !!}>@lang('Actual')</th><th {!! $thr !!}>%</th></tr>
                @foreach ($d['kpis'] as $k)
                    <tr><td {!! $td !!}>{{ __($k->label) }}</td><td {!! $td !!}>{{ $k->period }}</td><td {!! $tdr !!}>{{ Board::show($k->kind, $k->target) }}</td><td {!! $tdr !!}>{{ Board::show($k->kind, $k->actual) }}</td><td {!! $tdr !!}>{{ $k->pct === null ? '—' : number_format($k->pct, 1) . '%' }}</td></tr>
                @endforeach
            </table>
        @endif

    @elseif ($code === 'shipments')
        @foreach (['late' => __('Past their ETD'), 'due' => __('Due in the next 14 days')] as $k => $label)
            <h3 {!! $h !!}>{{ $label }} ({{ $d[$k]->count() }})</h3>
            @if ($d[$k]->isEmpty())<p {!! $none !!}>@lang('None.')</p>
            @else
                <table width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse">
                    <tr><th {!! $th !!}>@lang('Shipment')</th><th {!! $th !!}>@lang('Buyer')</th><th {!! $th !!}>@lang('Destination')</th><th {!! $thr !!}>@lang('Ex-factory')</th><th {!! $thr !!}>@lang('ETD')</th></tr>
                    @foreach ($d[$k] as $s)
                        <tr><td {!! $td !!}>{{ $s->code }}</td><td {!! $td !!}>{{ $s->buyer ?: '—' }}</td><td {!! $td !!}>{{ $s->destination ?: '—' }}</td><td {!! $tdr !!}>{{ $date($s->ex_factory_on) }}</td><td {!! $tdr !!}>{{ $date($s->etd) }}</td></tr>
                    @endforeach
                </table>
            @endif
        @endforeach

    @elseif ($code === 'receivables')
        <h3 {!! $h !!}>@lang('Open commission invoices') ({{ $d['invoices']->count() }})</h3>
        @if ($d['invoices']->isEmpty())<p {!! $none !!}>@lang('None.')</p>
        @else
            <table width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse">
                <tr><th {!! $th !!}>@lang('Invoice')</th><th {!! $th !!}>@lang('Payer')</th><th {!! $thr !!}>@lang('Due')</th><th {!! $thr !!}>@lang('Open (BDT)')</th></tr>
                @foreach ($d['invoices']->take(50) as $i)
                    <tr><td {!! $td !!}>{{ $i->code }}</td><td {!! $td !!}>{{ $i->payer ?: '—' }}</td><td {!! $tdr !!}><span style="{{ $i->overdue ? 'color:#dc2626;font-weight:600' : '' }}">{{ $date($i->due_on) }}</span></td><td {!! $tdr !!}>{{ $m($i->open_bdt) }}</td></tr>
                @endforeach
            </table>
        @endif
        <h3 {!! $h !!}>@lang('Totals')</h3>
        <table width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse">
            <tr><td {!! $td !!}>@lang('Commission to receive (overdue)')</td><td {!! $tdr !!}>{{ $m($d['accounts']['receivable_bdt']) }} ({{ $m($d['accounts']['receivable_overdue_bdt']) }})</td></tr>
            <tr><td {!! $td !!}>@lang('Export money still to come')</td><td {!! $tdr !!}>{{ $m($d['accounts']['to_come_bdt']) }}</td></tr>
        </table>

    @elseif ($code === 'commercial')
        <h3 {!! $h !!}>@lang('EXP forms to act on') ({{ $d['exps']->count() }})</h3>
        @if ($d['exps']->isEmpty())<p {!! $none !!}>@lang('None.')</p>
        @else
            <table width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse">
                <tr><th {!! $th !!}>@lang('EXP No.')</th><th {!! $th !!}>@lang('Shipment')</th><th {!! $th !!}>@lang('State')</th></tr>
                @foreach ($d['exps']->take(50) as $e)<tr><td {!! $td !!}>{{ $e->exp_no }}</td><td {!! $td !!}>{{ $e->shipment ?: '—' }}</td><td {!! $td !!}>{{ $e->state_label }}</td></tr>@endforeach
            </table>
        @endif
        <h3 {!! $h !!}>@lang('LCs near their dates') ({{ $d['lcs']->count() }})</h3>
        @if ($d['lcs']->isEmpty())<p {!! $none !!}>@lang('None.')</p>
        @else
            <table width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse">
                <tr><th {!! $th !!}>@lang('LC No.')</th><th {!! $th !!}>@lang('Buyer')</th><th {!! $thr !!}>@lang('Last shipment')</th><th {!! $thr !!}>@lang('Expiry')</th></tr>
                @foreach ($d['lcs']->take(50) as $l)<tr><td {!! $td !!}>{{ $l->lc_no }}</td><td {!! $td !!}>{{ $l->buyer ?: '—' }}</td><td {!! $tdr !!}>{{ $date($l->cur_last_ship) }}</td><td {!! $tdr !!}>{{ $date($l->cur_expires) }}</td></tr>@endforeach
            </table>
        @endif
        <h3 {!! $h !!}>@lang('BTB bills due in 30 days') ({{ $d['bills']->count() }}, BDT {{ $m($d['bills_bdt']) }})</h3>
        @if ($d['bills']->isEmpty())<p {!! $none !!}>@lang('None.')</p>
        @else
            <table width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse">
                <tr><th {!! $th !!}>@lang('BTB LC')</th><th {!! $th !!}>@lang('Bill')</th><th {!! $thr !!}>@lang('Maturity')</th><th {!! $thr !!}>@lang('Amount')</th></tr>
                @foreach ($d['bills'] as $b)<tr><td {!! $td !!}>{{ $b->btb_no }}</td><td {!! $td !!}>{{ $b->bill_no }}</td><td {!! $tdr !!}>{{ $date($b->maturity_on) }}</td><td {!! $tdr !!}>{{ $b->currency }} {{ $m($b->amount) }}</td></tr>@endforeach
            </table>
        @endif

    @elseif ($code === 'merchandising')
        <table width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin-top:12px">
            <tr><td {!! $td !!}>@lang('Late T&A tasks')</td><td {!! $tdr !!}>{{ $d['ta_n'] }}</td></tr>
            <tr><td {!! $td !!}>@lang('Samples due within 14 days')</td><td {!! $tdr !!}>{{ $d['samples_n'] }}</td></tr>
            <tr><td {!! $td !!}>@lang('Open CAPAs (past due)')</td><td {!! $tdr !!}>{{ $d['capa_n'] }} ({{ $d['capa_late'] }})</td></tr>
        </table>
        <h3 {!! $h !!}>@lang('Late T&A tasks')</h3>
        @if ($d['ta']->isEmpty())<p {!! $none !!}>@lang('None.')</p>
        @else
            <table width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse">
                <tr><th {!! $th !!}>@lang('Task')</th><th {!! $th !!}>@lang('Order')</th><th {!! $thr !!}>@lang('Planned')</th></tr>
                @foreach ($d['ta'] as $t)<tr><td {!! $td !!}>{{ $t->name }}</td><td {!! $td !!}>{{ $t->oid }}</td><td {!! $tdr !!}>{{ $date($t->planned_on) }}</td></tr>@endforeach
            </table>
        @endif

    @elseif ($code === 'attention')
        <h3 {!! $h !!}>@lang('Needs attention')</h3>
        @if (empty($d['lines']))<p {!! $none !!}>@lang('Nothing needs attention today.')</p>
        @else
            <table width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse">
                @foreach ($d['lines'] as $l)<tr><td {!! $td !!}>{{ __($l[0]) }}</td><td {!! $tdr !!}>{{ $l[1] }}</td></tr>@endforeach
            </table>
        @endif
        <h3 {!! $h !!}>@lang('Waiting for approval')</h3>
        @if (empty($d['approvals']))<p {!! $none !!}>@lang('Nothing is waiting for approval.')</p>
        @else
            <table width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse">
                @foreach ($d['approvals'] as $l)<tr><td {!! $td !!}>{{ __($l[0]) }}</td><td {!! $tdr !!}>{{ $l[1] }}</td></tr>@endforeach
            </table>
            <p {!! $none !!}>@lang('Each person sees their own list under My Approvals in the ERP.')</p>
        @endif
    @endif

        <p style="color:#94a3b8;font-size:11px;margin-top:24px">@lang('Sent by :site on a schedule. To stop or change it, open Report Emails in the ERP.', ['site' => $site])</p>
    </div>
</div>
</body>
</html>
