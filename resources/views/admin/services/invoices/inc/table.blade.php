{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('Invoice No')</th>
                            <th>@lang('Customer Name')</th>
                            <th>@lang('Month')</th>
                            <th>@lang('Note')</th>
                            <th class="text-end">@lang('Billed')</th>
                            <th class="text-end">@lang('Due')</th>
                            <th>@lang('Approval')</th>
                            <th>@lang('Status')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($invoices as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.serviceinvoice.print', $item->id) }}"
                                                    class="dropdown-item"><i class="bi bi-printer"></i>
                                                    Print</a>
                                            </li>
                                            @if ($item->approval_status === 'Pending')
                                                <li>
                                                    <a href="{{ route('admin.serviceinvoice.review', $item->id) }}">
                                                        <i class="fa fa-clipboard-check"></i> @lang('Review')
                                                    </a>
                                                </li>
                                            @endif
                                            <li>
                                                <a href="{{ route('admin.serviceinvoice.edit', $item->id) }}">
                                                    <i class="fa fa-edit"></i> @lang('Edit')
                                                </a>
                                            </li>
                                            <li>
                                                <a href="{{ route('admin.serviceinvoice.show', $item->id) }}">
                                                    <i class="fa fa-eye"></i> @lang('Show')
                                                </a>
                                            </li>
                                            <li>
                                                <button class="dropdown-item text-danger confirmationBtn"
                                                    data-question="@lang('Are you sure to remove this data from this list?')"
                                                    data-action="{{ route('admin.serviceinvoice.destroy', $item->id) }}">
                                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ $invoices->firstItem() + $loop->index }} </td>
                                <td> {{ $item->invoice_no }}</td>
                                <td> {{ optional($item->customer)->name }} </td>
                                <td> {{ optional($item->month)->name }}-{{ optional($item->year)->name }} </td>
                                <td> {{ $item->note }}</td>
                                <td class="text-end">{{ number_format($item->billed(), 2) }}</td>
                                <td class="text-end">{{ number_format((float) $item->service_due, 2) }}</td>
                                <td>
                                    <span class="badge bg-{{ ['Approved' => 'success', 'Rejected' => 'danger'][$item->approval_status] ?? 'warning text-dark' }}">
                                        {{ __($item->approval_status ?: 'Approved') }}
                                    </span>
                                    @if ($item->employee_id)
                                        <small class="text-muted d-block">{{ optional($item->employee)->name }}</small>
                                    @endif
                                </td>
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

{{ $invoices->links() }}
