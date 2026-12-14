@php
    $direction  = $data['direction'] ?? 'sales';
    $rows       = $data['rows'] ?? collect();
    $vatTotal   = $data['vatTotal'] ?? 0;
    $aitTotal   = $data['aitTotal'] ?? 0;
    $grandTotal = $data['grandTotal'] ?? 0;
    $from       = $data['from'] ?? '';
    $to         = $data['to'] ?? '';
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>{{ __('Tax Deducted at Source') }}</title>
    <style>
        body    { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #222; }
        h3      { margin: 0 0 2px; font-size: 14px; text-align: center; }
        .sub    { color: #666; font-size: 9px; margin-bottom: 8px; text-align: center; }
        table   { border-collapse: collapse; width: 100%; }
        th, td  { border: 1px solid #999; padding: 3px 4px; }
        th      { background: #f1f1f1; text-align: center; font-size: 8px; }
        .num    { text-align: right; }
        .empty  { text-align: center; color: #777; padding: 12px; }
        .sumtbl { width: 45%; margin-left: auto; margin-top: 10px; }
        .warn   { color: #b00; }
    </style>
</head>

<body>
    <h3>{{ __('Tax Deducted at Source') }}</h3>

    <div class="sub">
        {{ gs('site_name') }}
        &nbsp;|&nbsp; {{ $direction === 'sales' ? __('Deducted from us (Receivable)') : __('Withheld by us (Payable)') }}
        &nbsp;|&nbsp; {{ $from }} {{ __('to') }} {{ $to }}
    </div>

    <table>
        <thead>
            <tr>
                <th>{{ __('SL') }}</th>
                <th>{{ __('Date') }}</th>
                <th>{{ __('Tax') }}</th>
                <th>{{ $direction === 'sales' ? __('Customer') : __('Supplier') }}</th>
                <th>{{ __('Amount') }}</th>
                <th>{{ __('Challan / Certificate No') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ optional($row->date)->format('d-m-Y') }}</td>
                    <td>{{ $row->tax_type }}</td>
                    <td>{{ optional($row->party)->company_name ?: (optional($row->party)->name ?: '-') }}</td>
                    <td class="num">{{ number_format($row->amount, 2) }}</td>
                    <td>{!! filled($row->challan_no) ? e($row->challan_no) : '<span class="warn">' . __('missing') . '</span>' !!}</td>
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="6">{{ __('No tax was deducted at source in this period.') }}</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="4" class="num">{{ __('Total') }}</th>
                <th class="num">{{ number_format($grandTotal, 2) }}</th>
                <th></th>
            </tr>
        </tfoot>
    </table>

    <table class="sumtbl">
        <tr>
            <td>{{ __('VAT') }}</td>
            <td class="num">{{ number_format($vatTotal, 2) }}</td>
        </tr>
        <tr>
            <td>{{ __('AIT') }}</td>
            <td class="num">{{ number_format($aitTotal, 2) }}</td>
        </tr>
        <tr>
            <th>{{ $direction === 'sales' ? __('Total Receivable') : __('Total Payable') }}</th>
            <th class="num">{{ number_format($grandTotal, 2) }}</th>
        </tr>
    </table>

    @include('report.inc.printed_by')
</body>

</html>
