{{-- Purchase history of one supplier. Expects: $purchases --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('SL')</th>
            <th>@lang('PID')</th>
            <th>@lang('Date')</th>
            <th>@lang('Invoice No')</th>
            <th class="text-end">@lang('Total QTY')</th>
            <th class="text-end">@lang('Total Amount')</th>
            <th class="text-end">@lang('Return Amount')</th>
            <th class="text-end">@lang('Paid Amount')</th>
            <th class="text-end">@lang('Due Payment / Settlement')</th>
            <th class="text-end">@lang('Due Amount')</th>
            <th>@lang('Payment Status')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($purchases as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td><a href="{{ route('admin.purchase.show', $item->id) }}">{{ $item->pid }}</a></td>
                <td>{{ $item->date }}</td>
                <td>{{ $item->reference_invoice_no }}</td>
                <td class="text-end">{{ (float) $item->purchasedetail->sum('qty') }}</td>
                <td class="text-end">{{ number_format((float) $item->totalamount, 2) }}</td>
                <td class="text-end">{{ number_format((float) $item->return_amount, 2) }}</td>
                <td class="text-end">{{ number_format((float) $item->paid_amount, 2) }}</td>
                <td class="text-end">{{ number_format((float) $item->due_adjusted, 2) }}</td>
                <td class="text-end">{{ number_format((float) $item->order_due, 2) }}</td>
                <td><span class="btn btn-{{ statusButton($item->payment_status) }} btn-sm">{{ $item->payment_status }}</span></td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <th colspan="4" class="text-end">@lang('Total')</th>
            <th class="text-end">{{ (float) $purchases->sum(fn ($p) => $p->purchasedetail->sum('qty')) }}</th>
            <th class="text-end">{{ number_format($purchases->sum('totalamount'), 2) }}</th>
            <th class="text-end">{{ number_format($purchases->sum('return_amount'), 2) }}</th>
            <th class="text-end">{{ number_format($purchases->sum('paid_amount'), 2) }}</th>
            <th class="text-end">{{ number_format($purchases->sum('due_adjusted'), 2) }}</th>
            <th class="text-end">{{ number_format($purchases->sum('order_due'), 2) }}</th>
            <th></th>
        </tr>
    </tfoot>
</table>
