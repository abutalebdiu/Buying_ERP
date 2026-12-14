{{-- The statement itself: screen, PDF, Excel and CSV share it. Expects: $report --}}
@php $money = fn ($v) => number_format((float) $v, 2); @endphp
<table class="table table-bordered pl">
    <tbody>
        <tr class="head"><th colspan="2">@lang('Sales') (@lang('without VAT and AIT'))</th></tr>
        <tr><td>@lang('Sales before discount')</td><td class="num">{{ $money($report['sales']['before_discount']) }}</td></tr>
        <tr><td>@lang('Less: Discount')</td><td class="num">{{ $money($report['sales']['discount']) }}</td></tr>
        <tr><td>@lang('Less: Sales Returns')</td><td class="num">{{ $money($report['sales']['returns']) }}</td></tr>
        <tr class="sum"><th>@lang('Net Sales')</th><th class="num">{{ $money($report['sales']['net']) }}</th></tr>

        <tr class="head"><th colspan="2">@lang('Cost of Goods Sold')</th></tr>
        <tr><td>@lang('Cost of goods sold')</td><td class="num">{{ $money($report['cost']['sold']) }}</td></tr>
        <tr><td>@lang('Less: Cost of goods returned')</td><td class="num">{{ $money($report['cost']['returned']) }}</td></tr>
        <tr class="sum"><th>@lang('Net Cost of Goods Sold')</th><th class="num">{{ $money($report['cost']['net']) }}</th></tr>

        <tr class="total"><th>@lang('Gross Profit') <small>(@lang('Net Sales - Cost'))</small></th><th class="num">{{ $money($report['gross']) }}</th></tr>

        <tr class="head"><th colspan="2">@lang('Add: Other Income')</th></tr>
        @forelse ($report['income'] as $label => $amount)
            <tr><td>{{ __($label) }}</td><td class="num">{{ $money($amount) }}</td></tr>
        @empty
            <tr><td>@lang('No other income')</td><td class="num">0.00</td></tr>
        @endforelse
        <tr class="sum"><th>@lang('Total Other Income')</th><th class="num">{{ $money($report['income_total']) }}</th></tr>

        <tr class="head"><th colspan="2">@lang('Less: Expenses')</th></tr>
        @forelse ($report['expenses'] as $label => $amount)
            <tr><td>{{ __($label) }}</td><td class="num">{{ $money($amount) }}</td></tr>
        @empty
            <tr><td>@lang('No expense')</td><td class="num">0.00</td></tr>
        @endforelse
        <tr class="sum"><th>@lang('Total Expenses')</th><th class="num">{{ $money($report['expense_total']) }}</th></tr>

        <tr class="total">
            <th>{{ $report['net'] < 0 ? __('Net Loss') : __('Net Profit') }} <small>(@lang('Gross Profit + Other Income - Expenses'))</small></th>
            <th class="num">{{ $money(abs($report['net'])) }}</th>
        </tr>

        <tr class="head"><th colspan="2">@lang('For information only, not part of profit')</th></tr>
        @foreach ($report['memo'] as $label => $amount)
            <tr><td>{{ __($label) }}</td><td class="num">{{ $money($amount) }}</td></tr>
        @endforeach
    </tbody>
</table>
