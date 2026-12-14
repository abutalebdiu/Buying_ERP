@php
    $money = fn ($v) => abs((float) $v) < 0.005 ? '' : number_format((float) $v, 2);
    $receivable = $report['side'] === \App\Lib\Ageing::RECEIVABLE;
    $linked = $linked ?? false;
@endphp

<table class="table table-sm table-bordered table-hover align-middle ageing">
    <thead>
        <tr class="head">
            <th>{{ $receivable ? __('Customer') : __('Supplier') }}</th>
            <th class="num">@lang('Oldest (days)')</th>
            @foreach (\App\Lib\Ageing::BANDS as [$limit, $label])
                <th class="num">{{ __($label) }}</th>
            @endforeach
            <th class="num">@lang('Brought forward / other')</th>
            <th class="num">@lang('Balance')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['rows'] as $row)
            <tr>
                <td>
                    @if ($linked)
                        <a href="{{ request()->fullUrlWithQuery(['party_id' => $row['id']]) }}#invoices">{{ $row['name'] }}</a>
                    @else
                        {{ $row['name'] }}
                    @endif
                    <small class="d-block text-muted">{{ $row['mobile'] }}</small>
                </td>
                <td class="num">{{ $row['oldest'] ?? '—' }}</td>
                @foreach (array_keys(\App\Lib\Ageing::BANDS) as $band)
                    <td class="num">{{ $money($row[$band]) }}</td>
                @endforeach
                <td class="num">{{ $money($row['other']) }}</td>
                <td class="num"><strong>{{ number_format($row['total'], 2) }}</strong></td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="text-center text-muted">@lang('Nothing outstanding')</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="total">
            <th colspan="2">@lang('Total')</th>
            @foreach (array_keys(\App\Lib\Ageing::BANDS) as $band)
                <th class="num">{{ number_format($report['sums'][$band], 2) }}</th>
            @endforeach
            <th class="num">{{ number_format($report['sums']['other'], 2) }}</th>
            <th class="num">{{ number_format($report['sums']['total'], 2) }}</th>
        </tr>
    </tfoot>
</table>
