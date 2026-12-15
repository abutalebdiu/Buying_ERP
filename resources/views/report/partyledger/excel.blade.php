{{-- One party's ledger as an Excel sheet: who it is for and the period, then the same table as the screen and PDF. --}}
@php $party = $statement['party']; @endphp
<table>
    <tr><td><strong>{{ gs('site_name') }}</strong></td></tr>
    <tr><td><strong>{{ ucfirst($statement['side']) }} Ledger</strong></td></tr>
    <tr><td>{{ $party->company_name ?: $party->name }}</td></tr>
    <tr><td>Period: {{ $statement['from'] ? date('d M Y', strtotime($statement['from'])) : 'Beginning' }} to {{ date('d M Y', strtotime($statement['to'] ?: date('Y-m-d'))) }}</td></tr>
    <tr><td></td></tr>
</table>
@include('report.partyledger.table', ['linked' => false])
