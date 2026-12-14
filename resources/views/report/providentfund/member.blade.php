{{-- One member's passbook. Expects: $statement, $excel --}}
@php
    $money = fn ($v) => $excel ? round((float) $v, 2) : number_format((float) $v, 2);
    $blank = fn ($v) => abs((float) $v) < 0.005 ? '' : $money($v);

    // Brought-forward rows are already inside the opening figure.
    $lines = $statement['employee']['rows']->concat($statement['employer']['rows'])
        ->reject(fn ($r) => $r->type === 'opening')
        ->sortBy([['date', 'asc'], ['id', 'asc']])->values();

    $own     = $statement['employee']['opening'];
    $company = $statement['employer']['opening'];
@endphp

<table class="table table-sm table-bordered table-hover pf">
    <thead>
        <tr>
            <th rowspan="2">Date</th>
            <th rowspan="2">Particulars</th>
            <th colspan="3" class="text-center">Member Share</th>
            <th colspan="3" class="text-center">Company Share</th>
            <th rowspan="2" class="num">Total Balance</th>
        </tr>
        <tr>
            @for ($i = 0; $i < 2; $i++)
                <th class="num">Added</th><th class="num">Paid / Less</th><th class="num">Balance</th>
            @endfor
        </tr>
    </thead>
    <tbody>
        <tr>
            <td></td>
            <td><strong>Opening Balance</strong></td>
            <td></td><td></td><td class="num">{{ $money($own) }}</td>
            <td></td><td></td><td class="num">{{ $money($company) }}</td>
            <td class="num">{{ $money($own + $company) }}</td>
        </tr>
        @forelse ($lines as $line)
            @php
                $signed = $line->signedAmount();
                $isOwn  = $line->share === 'employee';
                if ($isOwn) { $own = round($own + $signed, 2); } else { $company = round($company + $signed, 2); }
            @endphp
            <tr>
                <td>{{ date('d-M-y', strtotime($line->date)) }}</td>
                <td>{{ $line->note ?: ucfirst($line->type) }}</td>
                <td class="num">{{ $isOwn && $signed > 0 ? $money($signed) : '' }}</td>
                <td class="num">{{ $isOwn && $signed < 0 ? $money(-$signed) : '' }}</td>
                <td class="num">{{ $money($own) }}</td>
                <td class="num">{{ !$isOwn && $signed > 0 ? $money($signed) : '' }}</td>
                <td class="num">{{ !$isOwn && $signed < 0 ? $money(-$signed) : '' }}</td>
                <td class="num">{{ $money($company) }}</td>
                <td class="num">{{ $money($own + $company) }}</td>
            </tr>
        @empty
            <tr><td colspan="9" style="text-align: center">No movement in this period</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <th colspan="2">Closing Balance</th>
            @foreach (['employee', 'employer'] as $share)
                <th class="num">{{ $blank($statement[$share]['contribution'] + $statement[$share]['profit']) }}</th>
                <th class="num">{{ $blank($statement[$share]['withdrawn']) }}</th>
                <th class="num">{{ $money($statement[$share]['closing']) }}</th>
            @endforeach
            <th class="num">{{ $money($statement['total']['closing']) }}</th>
        </tr>
    </tfoot>
</table>

<h6>Summary</h6>
<table class="table table-sm table-bordered pf">
    <thead>
        <tr><th>Particulars</th><th class="num">Member Share</th><th class="num">Company Share</th><th class="num">Total</th></tr>
    </thead>
    <tbody>
        @foreach ([
            'opening' => 'Opening balance', 'contribution' => 'Add: contributions', 'profit' => 'Add: profit',
            'paid' => 'Less: paid', 'forfeited' => 'Less: forfeited', 'closing' => 'Closing balance',
        ] as $key => $text)
            <tr>
                <td>{{ $text }}</td>
                @foreach (['employee', 'employer', 'total'] as $share)
                    <td class="num">{{ $money($statement[$share][$key]) }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
