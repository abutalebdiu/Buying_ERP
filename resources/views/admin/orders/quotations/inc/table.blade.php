{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('QID')</th>
                            <th>@lang('Date')</th>
                            <th>@lang('Customer')</th>
                            <th>@lang('Total QTY')</th>
                            <th>@lang('Sub Total')</th>
                            <th>@lang('Discount')</th>
                            <th>@lang('VAT')</th>
                            <th>@lang('Total Amount')</th>
                            <th>@lang('Previous Due')</th>
                            <th>@lang('Total Due')</th>
                            <th>@lang('Entry By')</th>
                            <th>@lang('Status')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.quotation.edit', $item->id) }}">
                                                    <i class="fa fa-edit"></i> @lang('Edit')
                                                </a>
                                            </li>
                                            <li>
                                                <a href="{{ route('admin.quotation.show', $item->id) }}">
                                                    <i class="fa fa-eye"></i> @lang('Show')
                                                </a>
                                            </li>

                                            @if ($item->approval_status === 'Approved')
                                                <li>
                                                    <a href="{{ route('admin.order.create', ['quotation_id' => $item->id]) }}">
                                                        <i class="fa fa-cart-plus"></i> @lang('Create Order')
                                                        @if ($item->orders_count ?? 0)
                                                            <span class="badge bg-success ms-1">{{ $item->orders_count }}</span>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endif

                                            {{-- Only an employee submission awaiting review can be acted on --}}
                                            @if ($item->approval_status === 'Pending')
                                                <li>
                                                    <button type="submit" form="approve-{{ $item->id }}" class="dropdown-item text-success">
                                                        <i class="fa fa-check"></i> @lang('Approve')
                                                    </button>
                                                </li>
                                                <li>
                                                    <button type="submit" form="reject-{{ $item->id }}" class="dropdown-item text-danger">
                                                        <i class="fa fa-times"></i> @lang('Reject')
                                                    </button>
                                                </li>
                                            @endif
                                            <li>
                                                <a href="{{ route('admin.quotation.invoice.print', $item->id) }}">
                                                    <i class="fa fa-print"></i> @lang('Invoice Print')
                                                </a>
                                            </li>
                                            <li>
                                                <button class="dropdown-item text-danger confirmationBtn"
                                                    data-question="@lang('Are you sure to remove this data from this list?')"
                                                    data-action="{{ route('admin.quotation.destroy', $item->id) }}">
                                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ $orders->firstItem() + $loop->index }} </td>
                                <td><a href="{{ route('admin.quotation.show', $item->id) }}" target="_blank">  {{ $item->qid }} </a></td>
                                <td> {{ $item->date }} </td>
                                <td> {{ $item->customer?->company_name ?: $item->customer?->name }}</td>
                                <td> {{ array_key_exists('quotationdetail_sum_qty', $item->getAttributes()) ? (0 + $item->quotationdetail_sum_qty) : $item->quotationdetail->sum('qty') }}</td>
                                <td> {{ number_format($item->sub_total, 2) }}</td>
                                <td> {{ number_format($item->discount, 2) }}</td>
                                <td> {{ number_format($item->vat, 2) }}</td>
                                <td> {{ number_format($item->totalamount, 2) }}</td>
                                <td> {{ $item->previous_due === null ? '—' : number_format($item->previous_due, 2) }}</td>
                                <td> {{ $item->total_due === null ? '—' : number_format($item->total_due, 2) }}</td>
                                <td> {{ optional($item->entryuser)->name }}</td>

                                <td>
                                    <span
                                        class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span>

                                    @if ($item->approval_status !== 'Approved')
                                        @php
                                            $approvalBadge = $item->approval_status === 'Pending' ? 'warning' : 'danger';
                                        @endphp
                                        <span class="badge bg-{{ $approvalBadge }}">{{ __($item->approval_status) }}</span>
                                    @endif

                                    @if ($item->employee_id)
                                        <small class="d-block text-muted">
                                            @lang('by') {{ optional($item->employee)->name }}
                                        </small>
                                    @endif
                                </td>

                            </tr>

                            {{-- Kept outside the row: a form cannot be nested inside a table cell's
                                 dropdown and still submit reliably, so the menu buttons target these. --}}
                            @if ($item->approval_status === 'Pending')
                                <form id="approve-{{ $item->id }}" action="{{ route('admin.quotation.approve', $item->id) }}"
                                      method="POST" class="d-none">@csrf</form>
                                <form id="reject-{{ $item->id }}" action="{{ route('admin.quotation.reject', $item->id) }}"
                                      method="POST" class="d-none">@csrf</form>
                            @endif
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

{{ $orders->links() }}
