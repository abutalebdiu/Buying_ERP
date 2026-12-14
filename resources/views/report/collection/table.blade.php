{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('SL')</th>
            <th>@lang('Date')</th>
            <th>@lang('Invoice')</th>
            <th>@lang('Customer')</th>
            @foreach ($columns as $heading)
                <th class="text-end">{{ __($heading) }}</th>
            @endforeach
            <th>@lang('Status')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($orders as $order)
            @php $summary = \App\Lib\OrderSummary::of($order); @endphp
            <tr>
                <td>{{ $orders->firstItem() + $loop->index }}</td>
                <td>{{ $order->date }}</td>
                <td><a href="{{ route('admin.order.show', $order->id) }}">{{ $order->invoice_no ?: $order->oid }}</a></td>
                <td>{{ $order->customer?->company_name ?: $order->customer?->name }}</td>
                @foreach ($columns as $key => $heading)
                    <td class="text-end {{ $key === 'due' && $summary[$key] > 0 ? 'text-danger fw-bold' : '' }}">
                        {{ number_format($summary[$key], 2) }}
                    </td>
                @endforeach
                <td><span class="btn btn-{{ statusButton($order->payment_status) }} btn-sm">{{ $order->payment_status }}</span></td>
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
            @foreach ($columns as $key => $heading)
                <th class="text-end">{{ number_format($totals[$key], 2) }}</th>
            @endforeach
            <th></th>
        </tr>
    </tfoot>
</table>

{{ $orders->links() }}
