<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('QID')</th>
            <th>@lang('Date')</th>
            <th>@lang('Customer')</th>
            <th>@lang('Amount')</th>
            <th>@lang('Status')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($quotations as $item)
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a href="{{ route('employee.quotation.show', $item->id) }}" class="dropdown-item">@lang('View')</a>
                            </li>
                            {{-- Only a submission nobody has acted on yet can be withdrawn --}}
                            @if ($item->approval_status === 'Pending' && is_null($item->approved_at))
                                <li>
                                    <form action="{{ route('employee.quotation.destroy', $item->id) }}" method="POST"
                                        onsubmit="return confirm('@lang('Withdraw this quotation?')')">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">@lang('Withdraw')</button>
                                    </form>
                                </li>
                            @endif
                        </ul>
                    </div>
                </td>
                <td>{{ $item->qid }}</td>
                <td>{{ $item->date }}</td>
                <td>{{ optional($item->customer)->name }}</td>
                <td>{{ number_format((float) $item->totalamount, 2) }}</td>
                <td>
                    @php
                        $badge = ['Pending' => 'warning', 'Approved' => 'success', 'Rejected' => 'danger'][$item->approval_status] ?? 'secondary';
                    @endphp
                    <span class="badge bg-{{ $badge }}">{{ __($item->approval_status) }}</span>
                </td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">{{ __($emptyMessage ?? 'No quotations yet') }}</td>
            </tr>
        @endforelse
    </tbody>
</table>

@if ($quotations instanceof \Illuminate\Contracts\Pagination\Paginator)
    <div class="mt-3">{{ $quotations->links() }}</div>
@endif
