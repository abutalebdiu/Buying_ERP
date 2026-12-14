{{-- One party's printed ledger. Expects: $statement, $withBalance --}}
@php
    $customer = $statement['side'] === 'customer';
    $closing  = (float) $statement['closing'];
@endphp

@include('report.partyledger.letterhead', [
    'party'        => $statement['party'],
    'title'        => $statement['side'] . ' Ledger',
    'from'         => $statement['from'],
    'to'           => $statement['to'],
    'balance'      => $closing,
    'balanceLabel' => $customer ? 'Balance Due' : 'Balance Payable',
    'creditLabel'  => $customer ? 'Credit Balance' : 'Receivable from Supplier',
])

@include('report.partyledger.table', ['linked' => false])

@if (abs($closing) > 0.004)
    <p><strong>In words:</strong> {{ \App\Lib\TakaInWords::of($closing) }}
        ({{ $statement['closingOn'] }})</p>
@endif
@if ($statement['advance'] > 0)
    <p>Unadjusted advance (not included in the balance): <strong>{{ number_format($statement['advance'], 2) }}</strong></p>
@endif
<p>Please check this statement and report any difference within 7 days.</p>

<table class="signs">
    <tr>
        <td><div>Prepared by</div></td>
        <td><div>Authorised Signature</div></td>
        <td><div>Confirmed by {{ ucfirst($statement['side']) }}</div></td>
    </tr>
</table>

@include('report.inc.printed_by')
