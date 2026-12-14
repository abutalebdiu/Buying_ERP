<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Statement - {{ $supplier->company_name ?: $supplier->name }}</title>
    <style>
        @page  { margin: 24px 24px 36px; }
        body   { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #222; }
        table  { width: 100%; border-collapse: collapse; }
        thead  { display: table-header-group; }
        tr     { page-break-inside: avoid; }
        th, td { border: 1px solid #999; padding: 3px 4px; vertical-align: top; }
        th     { background: #f1f1f1; }
        /* The totals belong at the end, not at the foot of every page. */
        .ledger tfoot { display: table-row-group; }
        .num   { text-align: right; white-space: nowrap; }
        .summary { width: 45%; margin: 10px 0 0 55%; page-break-inside: avoid; }
        @include('report.partyledger.letterhead_style')
    </style>
</head>

<body>
    <div class="pageno"></div>

    @include('report.partyledger.letterhead', [
        'party'        => $supplier,
        'title'        => 'Supplier Statement (Detailed)',
        'from'         => $ledger['from'],
        'to'           => $ledger['to'],
        'balance'      => (float) $ledger['closing'],
        'balanceLabel' => 'Balance Payable',
        'creditLabel'  => 'Receivable from Supplier',
    ])

    @include('admin.customers.ledger_table', ['linked' => false])

    <table class="summary">
        <tr><td>Opening Balance</td><td class="num">{{ number_format($ledger['opening'], 2) }}</td></tr>
        <tr><td>Add: Purchases and refunds received (Credit)</td><td class="num">{{ number_format($ledger['totals']['credit'], 2) }}</td></tr>
        <tr><td>Less: Payments, deductions and returns (Debit)</td><td class="num">{{ number_format($ledger['totals']['debit'], 2) }}</td></tr>
        <tr>
            <th style="text-align: left">{{ $ledger['closing'] < 0 ? 'Receivable from Supplier' : 'Balance Payable' }}</th>
            <th class="num">{{ number_format(abs($ledger['closing']), 2) }}</th>
        </tr>
        @if ($ledger['advance'] > 0)
            <tr><td>Unused advance with the supplier</td><td class="num">{{ number_format($ledger['advance'], 2) }}</td></tr>
        @endif
    </table>

    @if (abs($ledger['closing']) > 0.004)
        <p><strong>In words:</strong> {{ \App\Lib\TakaInWords::of($ledger['closing']) }}
            {{ $ledger['closing'] < 0 ? '(receivable)' : '' }}</p>
    @endif

    @include('report.inc.printed_by')
</body>

</html>
