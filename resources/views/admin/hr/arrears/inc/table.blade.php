{{-- Two month columns, and they are not the same thing: "Pay In" is the payroll
     run that settles it, "Arrear For" is the month the shortfall belongs to. --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Employee ID')</th>
            <th>@lang('Employee')</th>
            <th>@lang('Department')</th>
            <th>@lang('Pay In')</th>
            <th>@lang('Arrear For')</th>
            <th>@lang('Amount')</th>
            <th>@lang('Note')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($arrears as $item)
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a href="{{ route('admin.arrearsalary.show', $item->id) }}"
                                    class="dropdown-item"><i class="bi bi-eye"></i> {{ __('View') }}</a>
                            </li>
                            <li>
                                <a href="{{ route('admin.arrearsalary.edit', $item->id) }}"
                                    class="dropdown-item"><i class="bi bi-pencil"></i> {{ __('Edit') }}</a>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                    data-question="@lang('Delete this arrear?')"
                                    data-action="{{ route('admin.arrearsalary.destroy', $item->id) }}"><i class="bi bi-trash"></i> {{ __('Delete') }}</button>
                            </li>
                        </ul>
                    </div>
                </td>
                <td>{{ $arrears->firstItem() + $loop->index }}</td>
                <td>{{ optional($item->employee)->emp_id }}</td>
                <td>{{ optional($item->employee)->name }}</td>
                <td>{{ optional(optional($item->employee)->department)->name }}</td>
                <td>{{ optional($item->month)->name }} {{ optional($item->year)->name }}</td>
                <td class="text-muted">
                    {{ optional($item->arrearmonth)->name ?: '—' }} {{ optional($item->arrearyear)->name }}
                </td>
                <td class="num">{{ number_format((float) $item->amount, 2) }}</td>
                <td>{{ $item->note }}</td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">@lang('No arrears recorded.')</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td colspan="7" class="text-end">@lang('Total')</td>
            <td class="num">{{ number_format((float) $totalAmount, 2) }}</td>
            <td></td>
        </tr>
    </tfoot>
</table>

{{ $arrears->links() }}
