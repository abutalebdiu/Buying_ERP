@php
    $money = fn ($v) => number_format((float) $v, 2);
    $linked = $linked ?? false;
@endphp

<table class="table table-sm table-bordered align-middle cf">
    <thead>
        <tr class="head">
            <th>@lang('Where the cash came from and went')</th>
            <th class="num" style="width:200px">
                {{ date('d M Y', strtotime($report['from'])) }} — {{ date('d M Y', strtotime($report['to'])) }}
            </th>
        </tr>
    </thead>
    <tbody>
        <tr class="subtotal">
            <th>@lang('Cash and bank at the start')</th>
            <th class="num">{{ $money($report['opening']) }}</th>
        </tr>
        @foreach ($report['sections'] as $section)
            <tr class="section">
                <th colspan="2">{{ __($section['label']) }}</th>
            </tr>
            @forelse ($section['rows'] as $row)
                <tr>
                    <td style="padding-left:28px">
                        <code>{{ $row['account']->code }}</code>
                        @include('report.inc.ledger_link', ['account' => $row['account'], 'from' => $report['from'], 'to' => $report['to']])
                        <small class="text-muted">{{ $row['amount'] > 0 ? __('received') : __('paid') }}</small>
                    </td>
                    <td class="num">{{ $money($row['amount']) }}</td>
                </tr>
            @empty
                <tr>
                    <td style="padding-left:28px" class="text-muted">@lang('Nothing in this period')</td>
                    <td class="num">{{ $money(0) }}</td>
                </tr>
            @endforelse
            <tr class="subtotal">
                <th>@lang('Net cash from') {{ __($section['label']) }}</th>
                <th class="num">{{ $money($section['total']) }}</th>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr class="total">
            <th>@lang('Net change in cash')</th>
            <th class="num">{{ $money($report['net']) }}</th>
        </tr>
        <tr class="total">
            <th>@lang('Cash and bank at the end')</th>
            <th class="num">{{ $money($report['closing']) }}</th>
        </tr>
    </tfoot>
</table>
