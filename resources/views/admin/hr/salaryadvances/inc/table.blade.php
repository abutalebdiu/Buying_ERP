{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('Date')</th>
                            <th>@lang('Employee')</th>
                            <th>@lang('Month')</th>
                            <th>@lang('Payment Method')</th>
                            <th>@lang('Account')</th>
                            <th>@lang('Amount')</th>
                            <th>@lang('Note')</th>
                            <th>@lang('Status')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($salaryadvances as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.salaryadvance.edit', $item->id) }}"
                                                    class="dropdown-item"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                                    data-question="@lang('Are you sure to remove this salary advance?')"
                                                    data-action="{{ route('admin.salaryadvance.destroy', $item->id) }}"><i class="fa fa-trash-alt"></i> @lang('Remove')</button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ $salaryadvances->firstItem() + $loop->index }} </td>
                                <td> {{ $item->date }}</td>
                                <td> {{ optional($item->employee)->name }} </td>
                                <td> {{ optional($item->month)->name }} - {{ optional($item->yearname)->name }} </td>
                                <td> {{ optional($item->paymentmethod)->name }} </td>
                                <td> {{ optional($item->account)->title }} </td>
                                <td> {{ number_format($item->amount) }}</td>
                                <td> {{ $item->note }}</td>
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

{{ $salaryadvances->links() }}
