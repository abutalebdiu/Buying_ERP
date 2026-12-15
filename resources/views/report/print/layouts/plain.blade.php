{{--
    The Excel and CSV layout for every report: the company, the report title,
    the period and the filters as the first rows, then the report's table.
    No styling and no picture, so the spreadsheet reader takes it as data.
--}}
@php
    $plainPeriod = \App\Lib\ReportFormat::period($data['range_date'] ?? null, $data['as_of'] ?? null);
    $plainFilters = array_filter($data['report_filters'] ?? [], fn ($v) => $v !== null && $v !== '');
@endphp
<table>
    <tr><td><strong>{{ gs('site_name') }}</strong></td></tr>
    <tr><td><strong>{{ trim($__env->yieldContent('title')) }}</strong></td></tr>
    @if ($plainPeriod)<tr><td>{{ $plainPeriod }}</td></tr>@endif
    @foreach ($plainFilters as $label => $value)<tr><td>{{ __($label) }}: {{ $value }}</td></tr>@endforeach
    <tr><td>@lang('Printed by') {{ \App\Lib\ReportFormat::printedBy() }}, {{ \App\Lib\ReportFormat::printedAt() }}</td></tr>
    <tr><td></td></tr>
</table>
@yield('content')
