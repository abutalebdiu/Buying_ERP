@php $money = fn ($v) => (float) $v == 0.0 ? '' : number_format((float) $v, 2); @endphp

<table class="table table-sm table-bordered align-middle oc">
    <thead>
        <tr class="head">
            <th>@lang('Cost')</th>
            @foreach ($report['months'] as $month)
                <th class="num">{{ $month['label'] }}</th>
            @endforeach
            <th class="num">@lang('Total')</th>
            <th class="num">@lang('Last Year')</th>
            <th class="num">@lang('Change')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['rows'] as $row)
            <tr>
                <td style="white-space: normal">
                    <code>{{ $row['account']->code }}</code> {{ $row['account']->name }}
                </td>
                @foreach ($report['months'] as $month)
                    <td class="num">{{ $money($row['months'][$month['key']] ?? 0) }}</td>
                @endforeach
                <td class="num"><strong>{{ number_format($row['total'], 2) }}</strong></td>
                <td class="num">{{ $money($row['previous']) }}</td>
                <td class="num {{ $row['change'] !== null && $row['change'] > 0 ? 'text-danger' : 'text-success' }}">
                    {{ $row['change'] === null ? '—' : number_format($row['change'], 1) . '%' }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="{{ count($report['months']) + 4 }}" class="text-center text-muted py-4">
                    @lang('Nothing was spent in this period')
                </td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="total">
            <th>@lang('Total operating cost')</th>
            @foreach ($report['months'] as $month)
                <th class="num">{{ $money($report['totals'][$month['key']] ?? 0) }}</th>
            @endforeach
            <th class="num">{{ number_format($report['total'], 2) }}</th>
            <th class="num">{{ number_format($report['previous'], 2) }}</th>
            <th class="num">{{ $report['change'] === null ? '—' : number_format($report['change'], 1) . '%' }}</th>
        </tr>
    </tfoot>
</table>
