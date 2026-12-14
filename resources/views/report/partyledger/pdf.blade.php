<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>{{ $statements->count() === 1 ? 'Ledger - ' . $statements->first()['name'] : 'Ledgers' }}</title>
    <style>
        @page  { margin: 24px 24px 36px; }
        body   { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111; }
        .page  { page-break-after: always; }
        .page:last-child { page-break-after: auto; }
        table  { width: 100%; border-collapse: collapse; }
        thead  { display: table-header-group; }
        tr     { page-break-inside: avoid; }
        th, td { border: 1px solid #333; padding: 3px 4px; vertical-align: top; }
        /* The totals belong at the end, not at the foot of every page. */
        .pledger tfoot { display: table-row-group; }
        .pledger thead th { background: #eee; }
        .num   { text-align: right; white-space: nowrap; }
        .date  { white-space: nowrap; text-align: center; }
        .qty   { text-align: center; }
        .ref   { white-space: nowrap; }
        .signs { margin-top: 48px; }
        .signs td { border: 0; width: 33%; text-align: center; padding: 0 14px; }
        .signs div { border-top: 1px solid #333; padding-top: 3px; }
        @include('report.partyledger.letterhead_style')
    </style>
</head>

<body>
    <div class="pageno"></div>

    {{-- one party to a page: a single ledger, or every ledger in one file --}}
    @foreach ($statements as $statement)
        <div class="page">
            @include('report.partyledger.sheet')
        </div>
    @endforeach
</body>

</html>
