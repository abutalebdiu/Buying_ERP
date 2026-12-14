{{-- Previous → New, so a raise can be read at a glance and audited later. --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Date')</th>
            <th>@lang('Employee ID')</th>
            <th>@lang('Employee')</th>
            <th>@lang('Department')</th>
            <th>@lang('Effective From')</th>
            <th>@lang('Previous')</th>
            <th>@lang('Increment')</th>
            <th>@lang('New Salary')</th>
            <th>@lang('Note')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($increments as $item)
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a href="{{ route('admin.salaryincrement.show', $item->id) }}"
                                    class="dropdown-item"><i class="bi bi-eye"></i> {{ __('View') }}</a>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                    data-question="@lang('Delete this increment? If the salary has not changed since, it will be put back.')"
                                    data-action="{{ route('admin.salaryincrement.destroy', $item->id) }}"><i class="bi bi-trash"></i> {{ __('Delete') }}</button>
                            </li>
                        </ul>
                    </div>
                </td>
                <td>{{ $increments->firstItem() + $loop->index }}</td>
                <td>{{ $item->date }}</td>
                <td>{{ optional($item->employee)->emp_id }}</td>
                <td>{{ optional($item->employee)->name }}</td>
                <td>{{ optional(optional($item->employee)->department)->name }}</td>
                <td>{{ optional($item->month)->name }} {{ optional($item->year)->name }}</td>
                <td class="num text-muted">{{ number_format((float) $item->previous_amount, 2) }}</td>
                <td class="num text-success">
                    +{{ number_format((float) $item->increment_amount, 2) }}
                    <span class="small">({{ number_format((float) $item->increment_percent, 2) }}%)</span>
                </td>
                <td class="num fw-semibold">{{ number_format((float) $item->new_amount, 2) }}</td>
                <td>{{ $item->note }}</td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">@lang('No increment recorded yet.')</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td colspan="8" class="text-end">@lang('Total Increase')</td>
            <td class="num">{{ number_format((float) $totalAmount, 2) }}</td>
            <td colspan="2"></td>
        </tr>
    </tfoot>
</table>

{{ $increments->links() }}
