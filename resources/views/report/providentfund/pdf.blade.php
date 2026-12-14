<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page  { margin: 24px 24px 36px; }
        body   { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #111; }
        table  { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        thead  { display: table-header-group; }
        tfoot  { display: table-row-group; }
        tr     { page-break-inside: avoid; }
        th, td { border: 1px solid #555; padding: 2px 3px; vertical-align: top; }
        th     { background: #eee; }
        .num   { text-align: right; white-space: nowrap; }
        .head  { text-align: center; border-bottom: 2px solid #222; padding-bottom: 5px; margin-bottom: 8px; }
        .head h2 { margin: 0; font-size: 15px; }
        .head h3 { margin: 3px 0 0; font-size: 11px; }
        h6     { font-size: 10px; margin: 8px 0 4px; }
        .signs { margin-top: 46px; page-break-inside: avoid; }
        .signs td { border: 0; width: 33%; text-align: center; padding: 0 20px; }
        .signs div { border-top: 1px solid #222; padding-top: 3px; }
        .pageno { position: fixed; bottom: -22px; right: 0; font-size: 8px; color: #555; }
        .pageno:after { content: "Page " counter(page); }
    </style>
</head>

<body>
    <div class="pageno"></div>

    <div class="head">
        <h2>{{ gs('site_name') }}</h2>
        <div>{{ gs('address') }}@if (gs('phone')) · {{ gs('phone') }}@endif</div>
        <h3>{{ mb_strtoupper($title) }}</h3>
        <div>
            @if (isset($employee))
                <strong>{{ $employee->name }}</strong> ({{ $employee->emp_id }})
                {{ collect([$employee->designation, $employee->department?->name])->filter()->map(fn ($v) => '· ' . $v)->implode(' ') }}<br>
            @endif
            Period: {{ $from ? date('d M Y', strtotime($from)) : 'Beginning' }}
            to {{ date('d M Y', strtotime($to ?: date('Y-m-d'))) }}
        </div>
    </div>

    @include($table)

    <table class="signs">
        <tr>
            <td><div>Prepared by</div></td>
            <td><div>{{ isset($employee) ? 'Member' : 'Accounts' }}</div></td>
            <td><div>Authorised Signature</div></td>
        </tr>
    </table>

    @include('report.inc.printed_by')
</body>

</html>
