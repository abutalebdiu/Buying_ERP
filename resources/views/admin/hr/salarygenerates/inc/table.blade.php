{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('EMP ID')</th>
                            <th>@lang('EMP Name')</th>
                            <th>@lang('Month')</th>
                            <th>@lang('Basic Salary')</th>
                            <th>@lang('Advanced Salary')</th>
                            <th>@lang('Bonus')</th>
                            <th>@lang('Loan')</th>
                            <th>@lang('Deduction')</th>
                            <th>@lang('Provident Fund')</th>
                            <th>@lang('Net Payable')</th>
                            <th>@lang('Status')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($salarygenerates as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <a href="{{ route('admin.salarygenerate.show', $item->id) }}">
                                                    <i class="fa fa-eye"></i> @lang('Show')
                                                </a>
                                            </li>
                                            <li>
                                                <a href="{{ route('admin.salarygenerate.edit', $item->id) }}"
                                                    class="dropdown-item"><i class="bi bi-pencil-fill"></i> Edit</a>
                                            </li>
                                            <li>
                                                <a href="javascript:;" onclick="return confirmDelete('{{ route('admin.salarygenerate.destroy', $item->id) }}')"
                                                    class="text-danger dropdown-item"><i class="bi bi-trash-fill"></i>
                                                    Delete</a>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ $salarygenerates->firstItem() + $loop->index }} </td>
                                <td> {{ optional($item->employee)->emp_id }} </td>
                                <td> {{ optional($item->employee)->name }} </td>
                                <td> {{ optional($item->month)->name }} - {{ optional($item->year)->name }} </td>
                                <td>{{ $item->salary_amount }}</td>
                                <td>{{ $item->advance_salary_amount }}</td>
                                <td>{{ $item->bonus_amount }}</td>
                                <td>{{ $item->loan_amount }}</td>
                                <td>{{ $item->fine_amount }}</td>
                                <td>{{ $item->pf_amount }}</td>
                                <td>{{ $item->payable_amount }}</td>
                                <td> <span
                                        class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">No Data Found</td>
                            </tr>
                        @endforelse

                    </tbody>
                </table>

{{ $salarygenerates->links() }}
