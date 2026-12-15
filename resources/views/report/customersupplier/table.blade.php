{{-- Customer & Supplier Report table: shared by the screen, the PDFs and the Excel/CSV files. --}}
@php
    $money = fn ($v) => number_format((float) $v, 2);
    $rows = collect($all_contacts);
    $sum = fn ($k) => (float) $rows->sum($k);
@endphp
<table class="table table-sm table-bordered align-middle rpt-table">
    <thead>
        <tr>
            <th style="width:40px">#</th>
            <th>@lang('Contact')</th>
            <th>@lang('Type')</th>
            <th class="text-end">@lang('Purchases')</th>
            <th class="text-end">@lang('Purchase Returns')</th>
            <th class="text-end">@lang('Sales')</th>
            <th class="text-end">@lang('Sale Returns')</th>
            <th class="text-end">@lang('Opening Balance')</th>
            <th class="text-end">@lang('Due')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $i => $c)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $c['name'] }}</td>
                <td>{{ __(ucfirst((string) ($c['type'] ?? ''))) }}</td>
                <td class="text-end">{{ $money($c['total_purchase']) }}</td>
                <td class="text-end">{{ $money($c['total_purchase_return']) }}</td>
                <td class="text-end">{{ $money($c['total_sale']) }}</td>
                <td class="text-end">{{ $money($c['total_sale_return']) }}</td>
                <td class="text-end">{{ $money($c['opening_balance']) }}</td>
                <td class="text-end">{{ $money($c['total_due']) }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted py-4">@lang('No customers or suppliers')</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="rpt-total">
            <th colspan="3" class="text-end">@lang('Total')</th>
            <th class="text-end">{{ $money($sum('total_purchase')) }}</th>
            <th class="text-end">{{ $money($sum('total_purchase_return')) }}</th>
            <th class="text-end">{{ $money($sum('total_sale')) }}</th>
            <th class="text-end">{{ $money($sum('total_sale_return')) }}</th>
            <th class="text-end">{{ $money($sum('opening_balance')) }}</th>
            <th class="text-end">{{ $money($sum('total_due')) }}</th>
        </tr>
    </tfoot>
</table>
