{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('Order ID') </th>
                            <th>@lang('Customer')</th>
                            <th>@lang('QTY')</th>
                            <th>@lang('Amount')</th>
                            <th>@lang('Date')</th>
                            <th>@lang('Entry By')</th>
                            <th>@lang('Payment Status')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orderreturns as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.orderreturn.show', $item->id) }}">
                                                    <i class="fa fa-eye"></i> @lang('Show')
                                                </a>
                                            </li>
                                            <li>
                                                <a href="{{ route('admin.orderreturn.edit', $item->id) }}">
                                                    <i class="fa fa-edit"></i> @lang('Edit')
                                                </a>
                                            </li>
                                            <li>
                                                <button class="dropdown-item text-danger confirmationBtn"
                                                    data-question="@lang('Are you sure to remove this data from this list?')"
                                                    data-action="{{ route('admin.orderreturn.destroy', $item->id) }}">
                                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ $orderreturns->firstItem() + $loop->index }} </td>
                                <td> {{ optional($item->order)->oid }}</td>
                                <td> {{ optional($item->customer)->name }}</td>
                                <td> {{ (0 + $item->orderreturndetail_sum_qty) }}</td>
                                <td> {{ number_format($item->totalamount, 2) }}</td>
                                <td> {{ $item->created_at->format('d-m-Y') }} </td>
                                <td> {{ optional($item->entryuser)->name }}</td>
                                <td><span
                                        class="btn btn-{{ statusButton($item->payment_status) }} btn-sm">{{ $item->payment_status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

{{ $orderreturns->links() }}
