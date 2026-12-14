{{-- Shared by the screen and the PDF. Expects: $statement, $withBalance, $linked --}}
@php $money = fn ($v) => abs($v) > 0.004 ? number_format($v, 2) : ''; @endphp
<table class="table table-bordered table-hover pledger">
    <thead>
        <tr>
            <th class="date">Date</th>
            <th>Particulars</th>
            <th class="ref">Challan / Inv No</th>
            <th class="qty">Qty</th>
            <th class="num">DR</th>
            <th class="num">CR</th>
            @if ($withBalance)
                <th class="num">Balance</th>
            @endif
        </tr>
    </thead>
    <tbody>
        @if (abs($statement['opening']) > 0.004)
            <tr>
                <td class="date">{{ $statement['from'] ? date('d-M-y', strtotime($statement['from'])) : '' }}</td>
                <td class="details"><strong>Opening Balance</strong></td>
                <td></td>
                <td></td>
                <td class="num">{{ $money($statement['openingDr']) }}</td>
                <td class="num">{{ $money($statement['openingCr']) }}</td>
                @if ($withBalance)
                    <td class="num">{{ number_format($statement['opening'], 2) }}</td>
                @endif
            </tr>
        @endif
        @forelse ($statement['lines'] as $line)
            <tr>
                <td class="date">{{ date('d-M-y', strtotime($line['date'])) }}</td>
                <td class="details">{{ $line['particulars'] }}</td>
                <td>
                    @if ($linked && $line['link'] && adminCan($line['link'][0]))
                        <a href="{{ route($line['link'][0], $line['link'][1]) }}">{{ $line['ref'] }}</a>
                    @else
                        {{ $line['ref'] }}
                    @endif
                </td>
                <td class="qty">{{ $line['qty'] }}</td>
                <td class="num">{{ $money($line['dr']) }}</td>
                <td class="num">{{ $money($line['cr']) }}</td>
                @if ($withBalance)
                    <td class="num">{{ number_format($line['balance'], 2) }}</td>
                @endif
            </tr>
        @empty
            <tr>
                <td colspan="{{ $withBalance ? 7 : 6 }}" style="text-align: center">No transaction in this period</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <th colspan="4" style="text-align: center">TOTAL</th>
            <th class="num">{{ number_format($statement['dr'], 2) }}</th>
            <th class="num">{{ number_format($statement['cr'], 2) }}</th>
            @if ($withBalance)
                <th></th>
            @endif
        </tr>
        <tr>
            <th colspan="4" style="text-align: center">BALANCE ({{ $statement['closingOn'] }})</th>
            <th class="num">{{ $statement['closingOn'] === 'DR' ? number_format(abs($statement['closing']), 2) : '-' }}</th>
            <th class="num">{{ $statement['closingOn'] === 'CR' ? number_format(abs($statement['closing']), 2) : '-' }}</th>
            @if ($withBalance)
                <th></th>
            @endif
        </tr>
    </tfoot>
</table>
