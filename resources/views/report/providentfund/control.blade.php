{{-- Control account 2170 and its agreement with the members. Expects: $control, $excel --}}
@php
    $money = fn ($v) => $excel ? round((float) $v, 2) : number_format((float) $v, 2);
    $blank = fn ($v) => abs((float) $v) < 0.005 ? '' : $money($v);
@endphp

<h6>Ledger — 2170 Provident Fund Payable</h6>
<table class="table table-sm table-bordered table-hover pf">
    <thead>
        <tr>
            <th>Date</th><th>Entry No</th><th>Particulars</th><th>Member</th>
            <th class="num">Debit</th><th class="num">Credit</th><th class="num">Balance (Cr)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td></td><td></td><td><strong>Opening Balance</strong></td><td></td><td></td><td></td>
            <td class="num">{{ $money($control['opening']) }}</td>
        </tr>
        @forelse ($control['lines'] as $line)
            <tr>
                <td>{{ date('d-M-y', strtotime($line->date)) }}</td>
                <td>
                    @if (!$excel && adminCan('admin.journal.show') && !request()->has('pdf'))
                        <a href="{{ route('admin.journal.show', $line->entry_id) }}">{{ $line->entry_no }}</a>
                    @else
                        {{ $line->entry_no }}
                    @endif
                </td>
                <td>{{ $line->narration }}</td>
                <td>{{ $line->member }}</td>
                <td class="num">{{ $blank($line->debit) }}</td>
                <td class="num">{{ $blank($line->credit) }}</td>
                <td class="num">{{ $money($line->balance) }}</td>
            </tr>
        @empty
            <tr><td colspan="7" style="text-align: center">No entry in this period</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <th colspan="4">Total / Closing Balance</th>
            <th class="num">{{ $money($control['debit']) }}</th>
            <th class="num">{{ $money($control['credit']) }}</th>
            <th class="num">{{ $money($control['closing']) }}</th>
        </tr>
    </tfoot>
</table>

<h6>Reconciliation with the Members' Balances (as at the end of the period)</h6>
<table class="table table-sm table-bordered table-hover pf">
    <thead>
        <tr>
            <th>Member</th><th class="num">Fund Ledger</th><th class="num">Books (2170)</th><th class="num">Difference</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($control['members'] as $member)
            <tr>
                <td>{{ $member['name'] }}@if ($member['emp_id']) ({{ $member['emp_id'] }})@endif</td>
                <td class="num">{{ $money($member['fund']) }}</td>
                <td class="num">{{ $money($member['books']) }}</td>
                <td class="num">{{ $money($member['difference']) }}</td>
            </tr>
        @empty
            <tr><td colspan="4" style="text-align: center">Nothing is held in the fund</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <th>Total</th>
            <th class="num">{{ $money($control['fund']) }}</th>
            <th class="num">{{ $money($control['books']) }}</th>
            <th class="num">{{ $money($control['fund'] - $control['books']) }}</th>
        </tr>
    </tfoot>
</table>
