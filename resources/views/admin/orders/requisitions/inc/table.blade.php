{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('RUID')</th>
                            <th>@lang('Date')</th>
                            <th>@lang('Employee')</th>
                            <th>@lang('Taken')</th>
                            <th>@lang('Sold')</th>
                            <th>@lang('Returned')</th>
                            <th>@lang('Return')</th>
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
                                            @if ($item->isClosed())
                                                <li>
                                                    <a href="{{ route('admin.requisition.return', $item->id) }}">
                                                        <i class="fa fa-undo"></i> @lang('Edit Return')
                                                    </a>
                                                </li>
                                            @else
                                                <li>
                                                    <a href="{{ route('admin.requisition.edit', $item->id) }}">
                                                        <i class="fa fa-edit"></i> @lang('Edit')
                                                    </a>
                                                </li>
                                            @endif
                                            <li>
                                                <a href="{{ route('admin.requisition.show', $item->id) }}">
                                                    <i class="fa fa-eye"></i> @lang('Show')
                                                </a>
                                            </li>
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
                                                <a href="{{ route('admin.requisition.invoice.print', $item->id) }}">
                                                    <i class="fa fa-print"></i> @lang('Invoice Print')
                                                </a>
                                            </li>
                                            <li>
                                                <button class="dropdown-item text-danger confirmationBtn"
                                                    data-question="@lang('Are you sure to remove this data from this list?')"
                                                    data-action="{{ route('admin.requisition.destroy', $item->id) }}">
                                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ $orders->firstItem() + $loop->index }} </td>
                                <td> {{ $item->ruid }} </td>
                                <td> {{ $item->date }} </td>
                                <td> {{ optional($item->employee)->name }}</td>
                                <td> {{ (0 + $item->requisitiondetail_sum_qty) }}</td>
                                <td> {{ $item->isClosed() ? 0 + $item->sold_sum : '—' }}</td>
                                <td> {{ $item->isClosed() ? 0 + $item->returned_sum : '—' }}</td>
                                <td>
                                    @if ($item->isClosed())
                                        <span class="badge bg-success">@lang('Closed')</span>
                                    @elseif ($item->approval_status === 'Approved')
                                        <a href="{{ route('admin.requisition.return', $item->id) }}" class="btn btn-sm btn-warning">
                                            <i class="fa fa-undo"></i> @lang('Enter Return')
                                        </a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td> {{ optional($item->entryuser)->name }}</td>

                                <td>
                                    <span
                                        class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span>
                                    @if ($item->approval_status !== 'Approved')
                                        <span class="badge bg-{{ $item->approval_status === 'Pending' ? 'warning' : 'danger' }}">{{ __($item->approval_status) }}</span>
                                    @endif
                                </td>

                            </tr>
                            @if ($item->approval_status === 'Pending')
                                <form id="approve-{{ $item->id }}" action="{{ route('admin.requisition.approve', $item->id) }}"
                                      method="POST" class="d-none">@csrf</form>
                                <form id="reject-{{ $item->id }}" action="{{ route('admin.requisition.reject', $item->id) }}"
                                      method="POST" class="d-none">@csrf</form>
                            @endif
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        {{-- Totals of everything the filters match, not just this page. --}}
                        <tr>
                            <th colspan="5" class="text-end">@lang('Total')</th>
                            <th>{{ 0 + $totals->issued }}</th>
                            <th>{{ 0 + $totals->sold }}</th>
                            <th>{{ 0 + $totals->returned }}</th>
                            <th colspan="3"></th>
                        </tr>
                    </tfoot>
                </table>

{{ $orders->links() }}
