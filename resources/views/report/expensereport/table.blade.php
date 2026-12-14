{{-- The body of the Expense Report, shared by the screen, the PDF and Excel/CSV. Plain figures: no layout, no JS. --}}
@php $money = fn ($v) => number_format((float) $v, 2); @endphp

<table class="table table-sm table-bordered align-middle er" border="1">
    <thead>
        <tr class="head">
            <th>@lang('Category')</th>
            <th class="num">@lang('Expenses')</th>
            <th class="num">@lang('Amount')</th>
            <th class="num">@lang('Share %')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['categories'] as $category)
            <tr>
                <td>{{ $category['name'] }}</td>
                <td class="num">{{ $category['count'] }}</td>
                <td class="num">{{ $money($category['amount']) }}</td>
                <td class="num">{{ $category['share'] === null ? '' : number_format($category['share'], 1) }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted py-3">@lang('No approved expenses in this period')</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="total">
            <th>@lang('Total')</th>
            <th class="num">{{ $report['count'] }}</th>
            <th class="num">{{ $money($report['total']) }}</th>
            <th class="num"></th>
        </tr>
    </tfoot>
</table>

<table class="table table-sm table-bordered align-middle er" border="1">
    <thead>
        <tr class="head">
            <th>@lang('Date')</th>
            <th>@lang('Invoice')</th>
            <th>@lang('Voucher')</th>
            <th>@lang('Category')</th>
            <th>@lang('Spent By')</th>
            <th>@lang('Note')</th>
            <th>@lang('Status')</th>
            <th class="num">@lang('Amount')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['rows'] as $expense)
            <tr>
                <td>{{ date('d M Y', strtotime($expense->date ?: $expense->created_at)) }}</td>
                <td>{{ $expense->invoice_no }}</td>
                <td>{{ $expense->voucher_no }}</td>
                <td>{{ $expense->category?->name ?: 'Uncategorised' }}</td>
                <td>{{ $expense->expense_by_name ?: $expense->employee?->name }}</td>
                <td>{{ $expense->note }}</td>
                <td>{{ $expense->status }}</td>
                <td class="num">{{ $money($expense->total_amount) }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted py-3">@lang('No approved expenses in this period')</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="total">
            <th colspan="7">@lang('Total')</th>
            <th class="num">{{ $money($report['total']) }}</th>
        </tr>
    </tfoot>
</table>
