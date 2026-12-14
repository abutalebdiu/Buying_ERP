{{-- Contributions month by month, both shares together. Expects: $register, $excel --}}
@php
    $money = fn ($v) => $excel ? round((float) $v, 2) : number_format((float) $v, 2);
    $blank = fn ($v) => abs((float) $v) < 0.005 ? '' : $money($v);
@endphp

<table class="table table-sm table-bordered table-hover pf">
    <thead>
        <tr>
            <th>Member</th>
            @for ($m = 1; $m <= 12; $m++)
                <th class="num">{{ date('M', mktime(0, 0, 0, $m, 1)) }}</th>
            @endfor
            <th class="num">Member Share</th>
            <th class="num">Company Share</th>
            <th class="num">Total</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($register['rows'] as $row)
            <tr>
                <td>{{ $row['employee']->name }} ({{ $row['employee']->emp_id }})</td>
                @foreach ($row['months'] as $amount)
                    <td class="num">{{ $blank($amount) }}</td>
                @endforeach
                <td class="num">{{ $money($row['own']) }}</td>
                <td class="num">{{ $money($row['company']) }}</td>
                <td class="num"><strong>{{ $money($row['total']) }}</strong></td>
            </tr>
        @empty
            <tr><td colspan="16" style="text-align: center">No contribution in {{ $register['year'] }}</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <th>Total</th>
            @foreach ($register['months'] as $amount)
                <th class="num">{{ $blank($amount) }}</th>
            @endforeach
            <th class="num">{{ $money($register['own']) }}</th>
            <th class="num">{{ $money($register['company']) }}</th>
            <th class="num">{{ $money($register['total']) }}</th>
        </tr>
    </tfoot>
</table>

<table class="table table-sm table-bordered pf">
    <tbody>
        <tr><td>Contributions in this register</td><td class="num">{{ $money($register['total']) }}</td></tr>
        <tr><td>Provident fund on the {{ $register['year'] }} salary sheets (both shares)</td><td class="num">{{ $money($register['payroll']) }}</td></tr>
        <tr><th>Difference</th><th class="num">{{ $money($register['difference']) }}</th></tr>
    </tbody>
</table>
