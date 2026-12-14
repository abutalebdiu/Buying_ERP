{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th rowspan="2">@lang('Action')</th>
                            <th rowspan="2">@lang('SL')</th>
                            <th rowspan="2">@lang('Tnx No')</th>
                            <th rowspan="2">@lang('Customer Name')</th>
                            <th rowspan="2">@lang('Order No')</th>
                            <th colspan="6">@lang('Payment History')</th>
                            <th rowspan="2">@lang('Payment Method')</th>
                            <th rowspan="2">@lang('Account')</th>
                            <th rowspan="2">@lang('Date')</th>
                            <th rowspan="2">@lang('Note')</th>
                            <th rowspan="2">@lang('Entry By')</th>
                            <th rowspan="2">@lang('Status')</th>
                        </tr>
                        <tr>
                            <th>@lang('Advance Amount')</th>
                            <th>@lang('Amount')</th>
                            <th>@lang('Less Amount')</th>
                            <th>@lang('of which VAT')</th>
                            <th>@lang('of which AIT')</th>
                            <th>@lang('Total Amount')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orderpayments as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.orderpayment.edit', $item->id) }}">
                                                    <i class="bi bi-pencil"></i> @lang('Edit')
                                                </a>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                                    data-question="@lang('Are you sure to remove this payment? The order due and account balance will be recalculated.')"
                                                    data-action="{{ route('admin.orderpayment.destroy', $item->id) }}">
                                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ $orderpayments->firstItem() + $loop->index }} </td>
                                <td> {{ $item->tnx_no }} </td>
                                <td> <a href="{{ route('admin.customers.statement',$item->customer_id) }}"> {{ optional($item->customer)->company_name }} </a> </td>
                                <td> <a href="{{ route('admin.order.show',$item->order_id) }}"> {{ optional($item->order)->oid }}</a> </td>
                                <td> {{ number_format($item->advance_amount,2,'.',',') }} </td>
                                <td> {{ number_format($item->amount,2,'.',',') }} </td>
                                <td> {{ number_format($item->less_amount, 2) }} </td>
                                <td> {{ number_format($item->vat_deducted_amount, 2) }} </td>
                                <td> {{ number_format($item->ait_deducted_amount, 2) }} </td>
                                <td> {{ number_format($item->total_amount, 2) }} </td>
                                <td> {{ optional($item->paymentmethod)->name }}</td>
                                <td> {{ optional($item->account)->title }}</td>

                                <td> {{ $item->date }}</td>
                                <td> {{ $item->note }}</td>
                                <td>{{ optional($item->entryuser)->name }}</td>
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
                    <tfoot>
                        <tr>
                            {{-- The label covers SL..Order No, so the four figures land
                                 under the four Payment History columns they belong to.
                                 This row used to span 3 and print one page-only sum
                                 under "Advance Amount". --}}
                            <th></th>
                            <th colspan="4" class="text-end">@lang('Total')</th>
                            <th>{{ number_format((float) ($totals->advance_amount ?? 0), 2, '.', ',') }}</th>
                            <th>{{ number_format((float) ($totals->amount ?? 0), 2, '.', ',') }}</th>
                            <th>{{ number_format((float) ($totals->less_amount ?? 0), 2, '.', ',') }}</th>
                            <th>{{ number_format((float) ($totals->vat ?? 0), 2) }}</th>
                            <th>{{ number_format((float) ($totals->ait ?? 0), 2) }}</th>
                            <th>{{ number_format((float) ($totals->total_amount ?? 0), 2, '.', ',') }}</th>
                            <th colspan="6"></th>
                        </tr>
                    </tfoot>
                </table>

{{ $orderpayments->links() }}
