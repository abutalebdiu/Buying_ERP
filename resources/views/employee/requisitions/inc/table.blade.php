<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('RUID')</th>
            <th>@lang('Date')</th>
            <th>@lang('Items')</th>
            <th>@lang('Status')</th>
            <th>@lang('Return')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($requisitions as $item)
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a href="{{ route('employee.requisition.show', $item->id) }}" class="dropdown-item">@lang('View')</a>
                            </li>
                            @if ($item->approval_status === 'Pending' && is_null($item->approved_at))
                                <li>
                                    <form action="{{ route('employee.requisition.destroy', $item->id) }}" method="POST"
                                        onsubmit="return confirm('@lang('Withdraw this submission?')')">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">@lang('Withdraw')</button>
                                    </form>
                                </li>
                            @endif
                        </ul>
                    </div>
                </td>
                <td>{{ $item->ruid }}</td>
                <td>{{ $item->date }}</td>
                <td>{{ $item->requisitiondetail()->count() }}</td>
                <td>
                    @php
    $badge = ['Pending' => 'warning', 'Approved' => 'success', 'Rejected' => 'danger'][$item->approval_status] ?? 'secondary';
@endphp
                    <span class="badge bg-{{ $badge }}">{{ __($item->approval_status) }}</span>
                </td>
                <td>
                    @if ($item->isClosed())
                        @lang('Sold') {{ (float) $item->requisitiondetail()->sum('sold_qty') }},
                        @lang('Returned') {{ (float) $item->requisitiondetail()->sum('returned_qty') }}
                    @else
                        —
                    @endif
                </td>
            </tr>
        @empty
            <tr><td class="text-center text-muted" colspan="100%">{{ __($emptyMessage ?? 'Nothing submitted yet') }}</td></tr>
        @endforelse
    </tbody>
</table>

@if ($requisitions instanceof \Illuminate\Contracts\Pagination\Paginator)
    <div class="mt-3">{{ $requisitions->links() }}</div>
@endif
