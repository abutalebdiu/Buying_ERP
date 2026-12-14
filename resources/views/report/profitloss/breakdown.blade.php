{{-- Gross profit grouped one way. Expects: $rows, $heading --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('SL')</th>
            <th>{{ __($heading) }}</th>
            <th class="num text-end">@lang('Qty Sold')</th>
            <th class="num text-end">@lang('Net Sales')</th>
            <th class="num text-end">@lang('Cost')</th>
            <th class="num text-end">@lang('Gross Profit')</th>
            <th class="num text-end">@lang('Margin')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $row)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td class="text-start" style="white-space: normal">{{ $row['name'] }}</td>
                <td class="num text-end">{{ $row['qty'] }}</td>
                <td class="num text-end">{{ number_format($row['sales'], 2) }}</td>
                <td class="num text-end">{{ number_format($row['cost'], 2) }}</td>
                <td class="num text-end">{{ number_format($row['profit'], 2) }}</td>
                <td class="num text-end">{{ $row['sales'] > 0 ? number_format($row['profit'] / $row['sales'] * 100, 1) . '%' : '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center">@lang('No sale in this period')</td></tr>
        @endforelse
    </tbody>
    @if ($rows)
        @php $all = collect($rows); @endphp
        <tfoot>
            <tr>
                <th colspan="2" class="num text-end">@lang('Total')</th>
                <th class="num text-end">{{ round($all->sum('qty'), 2) }}</th>
                <th class="num text-end">{{ number_format($all->sum('sales'), 2) }}</th>
                <th class="num text-end">{{ number_format($all->sum('cost'), 2) }}</th>
                <th class="num text-end">{{ number_format($all->sum('profit'), 2) }}</th>
                <th class="num text-end">{{ $all->sum('sales') > 0 ? number_format($all->sum('profit') / $all->sum('sales') * 100, 1) . '%' : '-' }}</th>
            </tr>
        </tfoot>
    @endif
</table>
