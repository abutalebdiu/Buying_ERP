{{-- "Settlement" is the column that matters: a row paid from an account has
     already left the bank, a row marked "With salary" has not and will be added
     to the month's net pay. --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Invoice')</th>
            <th>@lang('Date')</th>
            <th>@lang('Employee ID')</th>
            <th>@lang('Employee')</th>
            <th>@lang('Department')</th>
            <th>@lang('Amount')</th>
            <th>@lang('Settlement')</th>
            <th>@lang('Note')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($overtimeallowances as $item)
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a href="{{ route('admin.overtimeallowance.show', $item->id) }}"
                                    class="dropdown-item"><i class="bi bi-eye"></i> {{ __('View') }}</a>
                            </li>
                            <li>
                                <a href="{{ route('admin.overtimeallowance.edit', $item->id) }}"
                                    class="dropdown-item"><i class="bi bi-pencil"></i> {{ __('Edit') }}</a>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                    data-question="@lang('Delete this overtime allowance? A payment already made will be reversed.')"
                                    data-action="{{ route('admin.overtimeallowance.destroy', $item->id) }}"><i class="bi bi-trash"></i> {{ __('Delete') }}</button>
                            </li>
                        </ul>
                    </div>
                </td>
                <td>{{ $overtimeallowances->firstItem() + $loop->index }}</td>
                <td>{{ $item->invoice_no }}</td>
                <td>{{ $item->date }}</td>
                <td>{{ optional($item->employee)->emp_id }}</td>
                <td>{{ optional($item->employee)->name }}</td>
                <td>{{ optional(optional($item->employee)->department)->name }}</td>
                <td class="num">{{ number_format((float) $item->amount, 2) }}</td>
                <td>
                    @if ($item->account_id)
                        <span class="badge bg-success">@lang('Paid')</span>
                        <span class="text-muted small">{{ optional($item->account)->title }}</span>
                    @else
                        <span class="badge bg-warning text-dark">@lang('With salary')</span>
                    @endif
                </td>
                <td>{{ $item->note }}</td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">@lang('No overtime recorded.')</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td colspan="7" class="text-end">@lang('Total')</td>
            <td class="num">{{ number_format((float) $totalAmount, 2) }}</td>
            <td colspan="2"></td>
        </tr>
    </tfoot>
</table>

{{ $overtimeallowances->links() }}
