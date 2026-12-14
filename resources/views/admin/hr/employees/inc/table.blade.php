{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover align-middle">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('EMP ID')</th>
            <th>@lang('Name')</th>
            <th>@lang('Designation')</th>
            <th>@lang('Mobile')</th>
            <th>@lang('Joined At')</th>
            <th class="text-end">@lang('Salary')</th>
            <th>@lang('Status')</th>
        </tr>
    </thead>
    <tbody>
        @php $current = false; @endphp
        @forelse ($Employees as $item)
            @php $group = $item->department ? (int) $item->department_id : 0; @endphp
            @if ($group !== $current)
                @php $current = $group; $total = $counts[$group] ?? null; @endphp
                <tr class="table-active">
                    <th></th>
                    <th colspan="6" class="text-start">
                        <i class="bi bi-diagram-3"></i> {{ $item->department?->name ?: __('No Department') }}
                        @if ($total) <span class="badge bg-primary">{{ $total->total }}</span> @endif
                    </th>
                    <th class="text-end">{{ $total ? number_format($total->salary, 2) : '' }}</th>
                    <th></th>
                </tr>
            @endif
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            @if ($item->status === 'Active')
                                <li>
                                    <form action="{{ route('admin.employee.portal', $item->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-success"><i class="bi bi-box-arrow-in-right"></i> @lang('Dashboard')</button>
                                    </form>
                                </li>
                            @endif
                            <li>
                                <a href="{{ route('admin.employee.show', $item->id) }}" class="dropdown-item"><i class="bi bi-eye"></i> @lang('Show')</a>
                            </li>
                            <li>
                                <a href="{{ route('admin.employee.edit', $item->id) }}" class="dropdown-item"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                    data-question="@lang('Delete this employee?')" data-action="{{ route('admin.employee.destroy', $item->id) }}"><i class="bi bi-trash"></i> @lang('Delete')</button>
                            </li>
                        </ul>
                    </div>
                </td>
                <td>{{ $Employees->firstItem() + $loop->index }}</td>
                <td>{{ $item->emp_id }}</td>
                <td class="text-start">
                    <a href="{{ route('admin.employee.show', $item->id) }}">{{ $item->name }}</a>
                    @if ($item->password)
                        <i class="bi bi-person-check text-success" title="@lang('Can sign in to the portal')"></i>
                    @endif
                </td>
                <td style="white-space: normal">{{ $item->designation }}</td>
                <td>{{ $item->mobile ?: '—' }}</td>
                <td>{{ $item->joindate ?: '—' }}</td>
                <td class="text-end">{{ number_format((float) $item->salary_amount, 2) }}</td>
                <td><span class="badge bg-{{ $item->status === 'Active' ? 'success' : 'secondary' }}">{{ __($item->status) }}</span></td>
            </tr>
        @empty
            <tr><td class="text-center text-muted" colspan="9">@lang('No Data Found')</td></tr>
        @endforelse
    </tbody>
    @if ($Employees->count())
        <tfoot>
            <tr>
                <th></th>
                <th colspan="6" class="text-end">@lang('Total') ({{ $counts->sum('total') }} @lang('employees'))</th>
                <th class="text-end">{{ number_format($totalSalary, 2) }}</th>
                <th></th>
            </tr>
        </tfoot>
    @endif
</table>

{{ $Employees->links() }}
