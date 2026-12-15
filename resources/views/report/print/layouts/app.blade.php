<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>@yield('title')</title>
    {{--
        One layout for every report PDF (App\Traits\PrintTrait).

        Nothing here is fetched over the network: the logo goes in as data and
        the fonts come from the PDF engine's own setup (config/pdf.php). A font
        or picture given as a web address made each PDF wait about a minute.
    --}}
    <style>
        @page { margin: 12mm 10mm 16mm 10mm; footer: html_rptFooter; }
        * { box-sizing: border-box; }
        body { font-family: solaimanlipi, sans-serif; font-size: 10px; color: #222; margin: 0; }
        h3 { text-align: center; font-size: 13px; margin: 6px 0; }
        h4, h5, h6 { margin: 6px 0 4px; }
        p { margin: 0 0 4px; }
        .table, table.table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .table th, .table td { padding: 4px 6px; border: 1px solid #c9ced6; text-align: left; vertical-align: top; }
        .table thead th, .table tr.head th, .table > tr:first-child > th { background: #eef1f6; color: #14213d; font-weight: bold; }
        .table tfoot th, .table tfoot td, .table tr.total th, .table tr.total td { background: #eef1f6; font-weight: bold; }
        .table-striped tbody tr:nth-child(odd) td { background: #fafbfc; }
        .text-end, .num, td.text-end, th.text-end, .table tr td .text-end { text-align: right; }
        .text-center { text-align: center; }
        .text-muted, small { color: #666; }
        .badge { padding: 0 3px; border: 1px solid #ccc; font-size: 9px; }
        .mt-10 { margin-top: 6px; }
        a { color: #222; text-decoration: none; }
        .no-pdf, .btn, form { display: none; }
    </style>
    @stack('print-style')
</head>
<body>
    <htmlpagefooter name="rptFooter">
        <table style="width:100%; border:none; border-top:1px solid #c9ced6; font-size:8.5px; color:#666; padding-top:3px">
            <tr>
                <td style="border:none; text-align:left; width:40%">{{ gs('site_name') }} · @yield('title')</td>
                <td style="border:none; text-align:center; width:20%">@lang('Page') {PAGENO} / {nbpg}</td>
                <td style="border:none; text-align:right; width:40%">@lang('Printed by') {{ \App\Lib\ReportFormat::printedBy() }} · {{ \App\Lib\ReportFormat::printedAt() }}</td>
            </tr>
        </table>
    </htmlpagefooter>

    @include('report.inc.letterhead', [
        'reportTitle' => trim($__env->yieldContent('title')),
        'period' => \App\Lib\ReportFormat::period($data['range_date'] ?? null, $data['as_of'] ?? null),
        'filters' => $data['report_filters'] ?? [],
        'embedLogo' => true,
    ])

    @yield('content')
</body>
</html>
