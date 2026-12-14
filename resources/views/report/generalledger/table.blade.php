@php
    $money = fn ($v) => (float) $v == 0.0 ? '' : number_format((float) $v, 2);
    $linked = $linked ?? false;
    $group = $report['account']->is_group;
@endphp

<table class="table table-sm table-bordered align-middle gl">
    <thead>
        <tr class="head">
            <th>@lang('Date')</th>
            <th>@lang('Entry')</th>
            <th>@lang('Details')</th>
            <th>@lang('Other side')</th>
            <th class="num">@lang('Debit')</th>
            <th class="num">@lang('Credit')</th>
            <th class="num">@lang('Balance')</th>
        </tr>
    </thead>
    <tbody>
        <tr class="subtotal">
            <th colspan="6">@lang('Opening balance')</th>
            <th class="num">{{ number_format($report['opening'], 2) }}</th>
        </tr>
        @forelse ($report['rows'] as $row)
            <tr>
                <td style="white-space:nowrap">{{ date('d M Y', strtotime($row['date'])) }}</td>
                <td style="white-space:nowrap">
                    @if ($linked && adminCan('admin.journal.show'))
                        <a href="{{ route('admin.journal.show', $row['entry_id']) }}">{{ $row['entry_no'] }}</a>
                    @else
                        {{ $row['entry_no'] }}
                    @endif
                    @if ($row['status'] !== 'Posted')
                        <small class="text-muted d-block">{{ __($row['status']) }}</small>
                    @endif
                </td>
                <td style="white-space:normal">
                    {{ $row['narration'] }}
                    @if ($group && $row['account'])
                        <small class="text-muted d-block">{{ $row['account']->code }} {{ $row['account']->name }}</small>
                    @endif
                </td>
                <td style="white-space:normal">{{ $row['contra'] }}</td>
                <td class="num">{{ $money($row['debit']) }}</td>
                <td class="num">{{ $money($row['credit']) }}</td>
                <td class="num">{{ number_format($row['balance'], 2) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="text-center text-muted">@lang('Nothing has been posted in this period')</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="total">
            <th colspan="4">@lang('Closing balance')</th>
            <th class="num">{{ number_format($report['debit'], 2) }}</th>
            <th class="num">{{ number_format($report['credit'], 2) }}</th>
            <th class="num">{{ number_format($report['closing'], 2) }}</th>
        </tr>
    </tfoot>
</table>
