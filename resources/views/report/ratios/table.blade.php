@php $money = fn ($v) => number_format((float) $v, 2); @endphp

<table class="table table-sm table-bordered align-middle ratio">
    <thead>
        <tr class="head">
            <th>@lang('Ratio')</th>
            <th>@lang('How it is worked out')</th>
            <th class="num" style="width:150px">@lang('Figures')</th>
            <th class="num" style="width:120px">@lang('Result')</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($report['ratios'] as $row)
            <tr>
                <td><strong>{{ __($row['name']) }}</strong>
                    <small class="d-block text-muted">{{ __($row['note']) }}</small>
                </td>
                <td><small>{{ __($row['formula']) }}</small></td>
                <td class="num"><small>{{ $money($row['parts'][0]) }} / {{ $money($row['parts'][1]) }}</small></td>
                <td class="num">
                    @if ($row['value'] === null)
                        <span class="text-muted">—</span>
                    @else
                        <strong>{{ number_format($row['value'], $row['unit'] === 'days' ? 1 : 2) }}{{ $row['unit'] === '%' ? '%' : ($row['unit'] === 'x' ? '×' : '') }}</strong>
                        @if ($row['unit'] === 'days')<small> @lang('days')</small>@endif
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
