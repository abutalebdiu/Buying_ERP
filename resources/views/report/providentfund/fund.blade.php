{{-- Fund statement: the movement of the fund, then each member. Expects: $fund, $excel --}}
@php
    $money  = fn ($v) => $excel ? round((float) $v, 2) : number_format((float) $v, 2);
    $rows   = collect($fund['rows']);
    $side   = fn (string $share, string $key) => $rows->sum(fn ($r) => $r['statement'][$share][$key]);
    $gap    = round($fund['totals']['closing'] - $fund['liability'], 2);
    $keys   = ['opening' => 'Opening', 'contribution' => 'Contributed', 'profit' => 'Profit',
        'paid' => 'Paid Out', 'forfeited' => 'Forfeited', 'closing' => 'Closing'];
@endphp

<h6>Movement of the Fund</h6>
<table class="table table-sm table-bordered pf">
    <thead>
        <tr><th>Particulars</th><th class="num">Member Share</th><th class="num">Company Share</th><th class="num">Total</th></tr>
    </thead>
    <tbody>
        @foreach ([
            'opening' => 'Opening balance', 'contribution' => 'Add: contributions', 'profit' => 'Add: profit credited',
            'paid' => 'Less: paid to members', 'forfeited' => 'Less: company share forfeited',
        ] as $key => $text)
            <tr>
                <td>{{ $text }}</td>
                <td class="num">{{ $money($side('employee', $key)) }}</td>
                <td class="num">{{ $money($side('employer', $key)) }}</td>
                <td class="num">{{ $money($side('employee', $key) + $side('employer', $key)) }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <th>Closing balance of the fund</th>
            <th class="num">{{ $money($side('employee', 'closing')) }}</th>
            <th class="num">{{ $money($side('employer', 'closing')) }}</th>
            <th class="num">{{ $money($fund['totals']['closing']) }}</th>
        </tr>
        <tr>
            <td colspan="3">Owed in the books — 2170 Provident Fund Payable</td>
            <td class="num">{{ $money($fund['liability']) }}</td>
        </tr>
        <tr>
            <td colspan="3">Difference</td>
            <td class="num">{{ $money($gap) }}</td>
        </tr>
    </tfoot>
</table>

<h6>Schedule of Members</h6>
<table class="table table-sm table-bordered pf">
    <thead>
        <tr>
            <th rowspan="2">Member</th>
            <th colspan="6" class="text-center">Member Share</th>
            <th colspan="6" class="text-center">Company Share</th>
            <th rowspan="2" class="num">Total</th>
        </tr>
        <tr>
            @for ($i = 0; $i < 2; $i++)
                @foreach ($keys as $text)
                    <th class="num">{{ $text }}</th>
                @endforeach
            @endfor
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $row)
            <tr>
                <td>
                    {{ $row['employee']->name }} ({{ $row['employee']->emp_id }})
                    @unless ($row['vested'])
                        <br><small>Company share not vested</small>
                    @endunless
                </td>
                @foreach (['employee', 'employer'] as $share)
                    @foreach (array_keys($keys) as $key)
                        <td class="num">{{ $money($row['statement'][$share][$key]) }}</td>
                    @endforeach
                @endforeach
                <td class="num"><strong>{{ $money($row['balances']['total']) }}</strong></td>
            </tr>
        @empty
            <tr><td colspan="14" style="text-align: center">No member holds a fund balance</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <th>Total</th>
            @foreach (['employee', 'employer'] as $share)
                @foreach (array_keys($keys) as $key)
                    <th class="num">{{ $money($side($share, $key)) }}</th>
                @endforeach
            @endforeach
            <th class="num">{{ $money($fund['totals']['closing']) }}</th>
        </tr>
    </tfoot>
</table>
