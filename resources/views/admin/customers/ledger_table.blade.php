{{-- Shared by the screen and the PDF. Expects: $ledger, $linked --}}
<table class="table table-bordered table-hover ledger">
    <thead>
        <tr>
            <th>@lang('Date')</th>
            <th>@lang('Type')</th>
            <th>@lang('Reference')</th>
            <th>@lang('Particulars')</th>
            @foreach (\App\Lib\CustomerLedger::PARTS as $heading)
                <th class="num">{{ __($heading) }}</th>
            @endforeach
            <th class="num">@lang('Debit')</th>
            <th class="num">@lang('Credit')</th>
            <th class="num">@lang('Balance')</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>{{ $ledger['from'] }}</td>
            <th colspan="10">@lang('Opening Balance')</th>
            <th class="num">{{ number_format($ledger['opening'], 2) }}</th>
        </tr>
        @forelse ($ledger['lines'] as $line)
            <tr>
                <td style="white-space: nowrap">{{ $line['date'] }}</td>
                <td>{{ __($line['type']) }}</td>
                <td>
                    @if ($linked && $line['link'])
                        <a href="{{ url($line['link']) }}">{{ $line['ref'] }}</a>
                    @else
                        {{ $line['ref'] }}
                    @endif
                </td>
                <td class="details">{{ $line['details'] }}</td>
                @foreach (array_keys(\App\Lib\CustomerLedger::PARTS) as $part)
                    <td class="num">{{ $line[$part] != 0 ? number_format($line[$part], 2) : '' }}</td>
                @endforeach
                <td class="num">{{ $line['debit'] != 0 ? number_format($line['debit'], 2) : '' }}</td>
                <td class="num">{{ $line['credit'] != 0 ? number_format($line['credit'], 2) : '' }}</td>
                <td class="num">{{ number_format($line['balance'], 2) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="12" style="text-align: center">@lang('No transaction in this period')</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <th colspan="4" class="num">@lang('Total / Closing Balance')</th>
            @foreach (array_keys(\App\Lib\CustomerLedger::PARTS) as $part)
                <th class="num">{{ number_format($ledger['totals'][$part], 2) }}</th>
            @endforeach
            <th class="num">{{ number_format($ledger['totals']['debit'], 2) }}</th>
            <th class="num">{{ number_format($ledger['totals']['credit'], 2) }}</th>
            <th class="num">{{ number_format($ledger['closing'], 2) }}</th>
        </tr>
    </tfoot>
</table>
