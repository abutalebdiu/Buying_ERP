{{--
    The printed page's letterhead (logo, company, title, period, filters) and footer (printed by, when).
    Hidden on screen; report.css shows them in print. report.inc.toolbar includes it, and so can any
    page that is printed as a report (Budget vs Actual, Order Profit, Stock on Hand, …).
    Expects: $title; optional $period, $filters.
--}}
@once
    @push('style-lib')
        <link rel="stylesheet" href="{{ assetv('assets/admin/css/report.css') }}">
    @endpush
@endonce
<div class="rpt-letterhead-wrap">
    @include('report.inc.letterhead', ['reportTitle' => $title, 'period' => $period ?? null, 'filters' => $filters ?? []])
</div>
<div class="rpt-print-footer">
    <table style="width:100%; border:none"><tr>
        <td style="border:none; text-align:left">{{ gs('site_name') }} · {{ __($title) }}</td>
        <td style="border:none; text-align:right">@lang('Printed by') {{ \App\Lib\ReportFormat::printedBy() }} · {{ \App\Lib\ReportFormat::printedAt() }}</td>
    </tr></table>
</div>
