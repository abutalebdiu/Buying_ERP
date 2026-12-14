{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th rowspan="2">@lang('Action')</th>
                            <th rowspan="2">@lang('SL')</th>
                            <th rowspan="2">@lang('Invoice No')</th>
                            <th rowspan="2">@lang('Date')</th>
                            <th rowspan="2">@lang('PO No')</th>
                            <th rowspan="2">@lang('PO Date')</th>
                            <th rowspan="2">@lang('Customer')</th>
                            <th rowspan="2">@lang('Total QTY')</th>
                            <th rowspan="2">@lang('Purchase Amount')</th>
                            <th rowspan="2">@lang('Sub Total')</th>
                            <th rowspan="2">@lang('Discount')</th>
                            <th rowspan="2">@lang('AIT')</th>
                            <th rowspan="2">@lang('VAT')</th>
                            <th rowspan="2">@lang('Total Amount')</th>
                            <th rowspan="2">@lang('Previous Due')</th>
                            <th rowspan="2">@lang('Total Due')</th>
                            <th rowspan="2">@lang('Return Amount')</th>
                            <th rowspan="2">@lang('Net Amount')</th>
                            <th colspan="4">@lang('Payment History')</th>
                            <th rowspan="2">@lang('Due Amount')</th>
                            <th rowspan="2">@lang('Payment Status')</th>
                            <th rowspan="2">@lang('Profit')</th>
                            <th rowspan="2">@lang('Reference')</th>
                            <th rowspan="2">@lang('Commission')</th>
                            <th rowspan="2">@lang('Status')</th>

                        </tr>
                        <tr>
                            <th>@lang('Advance Amount')</th>
                            <th>@lang('Amount')</th>
                            <th>@lang('Less Amount')</th>
                            <th>@lang('Total Amount')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $item)
                            @php
                                // withSum() returns NULL when there are no related rows, so a
                                // plain ?? would fall through and lazy-load the relation for
                                // every order without payments — the N+1 this was meant to remove.
                                // Test for the attribute's presence, not its value.
                                $hasQty = array_key_exists('orderdetail_sum_qty', $item->getAttributes());
                                $qty    = $hasQty ? (0 + $item->orderdetail_sum_qty) : $item->orderdetail->sum('qty');

                                $hasPay = array_key_exists('orderpayments_sum_amount', $item->getAttributes());
                                $pay = [];
                                foreach (['advance_amount', 'amount', 'less_amount', 'total_amount'] as $col) {
                                    $pay[$col] = $hasPay
                                        ? (float) ($item->{'orderpayments_sum_' . $col} ?? 0)
                                        : (float) $item->orderpayments->sum($col);
                                }
                            @endphp
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.order.edit', $item->id) }}">
                                                    <i class="fa fa-edit"></i> @lang('Edit')
                                                </a>
                                            </li>
                                            @if ($item->order_due > 0)
                                                <li>
                                                    <a href="{{ route('admin.orderpayment.create', ['order_id' => $item->id]) }}">
                                                        <i class="fa fa-money-bill"></i> @lang('Receive Payment')
                                                    </a>
                                                </li>
                                            @endif
                                            <li>
                                                <a href="{{ route('admin.order.show', $item->id) }}">
                                                    <i class="fa fa-eye"></i> @lang('Show')
                                                </a>
                                            </li>
                                            <li>
                                                <a href="{{ route('admin.order.invoice.print', $item->id) }}">
                                                    <i class="fa fa-print"></i> @lang('Invoice Print')
                                                </a>
                                            </li>
                                            <li>
                                                <a href="{{ route('admin.order.challan.print', $item->id) }}">
                                                    <i class="fa fa-print"></i> @lang('Challan Print')
                                                </a>
                                            </li>
                                            <li>
                                                <a
                                                    href="{{ route('admin.orderreturn.create') }}?order_id={{ $item->id }}">
                                                    <i class="fa fa-undo" aria-hidden="true"></i> @lang('Order Return')
                                                </a>
                                            </li>

                                            <li>
                                                <button class="dropdown-item text-danger confirmationBtn"
                                                    data-question="@lang('Are you sure to remove this data from this list?')"
                                                    data-action="{{ route('admin.order.destroy', $item->id) }}">
                                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ $orders->firstItem() + $loop->index }} </td>
                                <td><a href="{{ route('admin.order.show', $item->id) }}"> {{ $item->invoice_no }}
                                    </a></td>
                                <td> {{ $item->date }} </td>
                                <td> {{ $item->po_number }} </td>
                                <td> {{ $item->po_date }} </td>
                                <td> <a
                                        href="{{ route('admin.customers.statement', $item->customer_id) }}">{{ optional($item->customer)->company_name }}</a>
                                </td>
                                <td> {{ $qty }}</td>
                                <td> {{ number_format($item->purchase_amount, 2, '.', ',') }}</td>
                                <td> {{ number_format($item->sub_total, 2, '.', ',') }}</td>
                                <td> {{ number_format($item->discount_amount, 2, '.', ',') }}</td>
                                <td> {{ number_format($item->ait_amount, 2, '.', ',') }} @if ((float) $item->ait)
                                        ({{ $item->ait }}{{ $item->ait_type == 'Percentage' ? '%' : 'TK' }})
                                    @endif
                                </td>
                                <td> {{ number_format($item->vat_amount, 2, '.', ',') }} @if ((float) $item->vat)
                                        ({{ $item->vat }}{{ $item->vat_type == 'Percentage' ? '%' : 'TK' }})
                                    @endif
                                </td>
                                <td> {{ number_format($item->totalamount, 2, '.', ',') }}</td>
                                <td> {{ $item->previous_due === null ? '—' : number_format($item->previous_due, 2) }}</td>
                                <td> {{ $item->total_due === null ? '—' : number_format($item->total_due, 2) }}</td>
                                <td> {{ number_format($item->return_amount, 2, '.', ',') }}</td>
                                <td> {{ number_format($item->net_amount, 2, '.', ',') }}</td>
                                <td> {{ number_format($pay['advance_amount'], 2, '.', ',') }}</td>
                                <td> {{ number_format($pay['amount'], 2, '.', ',') }}</td>
                                <td> {{ number_format($pay['less_amount'], 2, '.', ',') }}</td>
                                <td> {{ number_format($pay['total_amount'], 2, '.', ',') }}</td>
                                <td> {{ number_format($item->order_due, 2, '.', ',') }}</td>
                                <td>
                                    <span
                                        class="btn btn-{{ statusButton($item->payment_status) }} btn-sm">{{ $item->payment_status }}</span>
                                </td>
                                <td>
                                    {{ $item->profit }}
                                </td>
                                <td>
                                    {{ optional($item->reference)->name }}
                                </td>
                                <td>
                                    @if ((float) $item->commission_amount)
                                        {{ $item->commission_amount }} ({{ $item->commission }}%)
                                    @endif
                                </td>
                                <td>
                                    <span
                                        class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span>
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

{{ $orders->links() }}
