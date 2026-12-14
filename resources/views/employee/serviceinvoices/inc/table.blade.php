<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('Invoice')</th>
            <th>@lang('Customer')</th>
            <th class="text-end">@lang('Charge')</th>
            <th class="text-end">@lang('Billed')</th>
            <th class="text-end">@lang('Collected')</th>
            <th>@lang('Status')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($invoices as $item)
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a href="{{ route('employee.serviceinvoice.show', $item->id) }}" class="dropdown-item">@lang('View')</a>
                            </li>
                            @if ($item->approval_status === 'Pending' && is_null($item->approved_at))
                                <li>
                                    <form action="{{ route('employee.serviceinvoice.destroy', $item->id) }}" method="POST"
                                        onsubmit="return confirm('@lang('Withdraw this submission?')')">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">@lang('Withdraw')</button>
                                    </form>
                                </li>
                            @endif
                        </ul>
                    </div>
                </td>
                <td>{{ $item->invoice_no }}</td>
                <td>{{ optional($item->customer)->name }}</td>
                <td class="text-end">{{ number_format((float) $item->amount, 2) }}</td>
                <td class="text-end">{{ number_format($item->billed(), 2) }}</td>
                <td class="text-end">
                    {{ number_format((float) $item->paid_amount + (float) $item->less_amount, 2) }}
                    @if ($item->approval_status === 'Approved' && $item->payment_status === 'Paid')
                        <span class="badge bg-success">@lang('Paid')</span>
                    @endif
                </td>
                <td>
                    @php
    $badge = ['Pending' => 'warning', 'Approved' => 'success', 'Rejected' => 'danger'][$item->approval_status] ?? 'secondary';
@endphp
                    <span class="badge bg-{{ $badge }}">{{ __($item->approval_status) }}</span>
                </td>
            </tr>
        @empty
            <tr><td class="text-center text-muted" colspan="100%">{{ __($emptyMessage ?? 'Nothing submitted yet') }}</td></tr>
        @endforelse
    </tbody>
</table>

@if ($invoices instanceof \Illuminate\Contracts\Pagination\Paginator)
    <div class="mt-3">{{ $invoices->links() }}</div>
@endif
