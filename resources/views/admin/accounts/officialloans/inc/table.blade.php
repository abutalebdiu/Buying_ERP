{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('Date')</th>
                            <th>@lang('Title')</th>
                            <th>@lang('Month')</th>
                            <th>@lang('Payment Method')</th>
                            <th>@lang('Account')</th>
                            <th>@lang('Amount')</th>
                            <th>@lang('Interest')</th>
                            <th>@lang('Total Amount')</th>
                            <th>@lang('Monthly Installment')</th>
                            <th>@lang('Paid Amount')</th>
                            <th>@lang('Unpaid Amount')</th>
                            <th>@lang('Note')</th>
                            <th>@lang('Status')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $paidamount = 0;
                            $unpaidamount = 0;
                        @endphp
                        
                        
                        @forelse($officialloans as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.officialloan.edit', $item->id) }}">
                                                    <i class="fa fa-edit"></i> @lang('Edit')
                                                </a>
                                            </li>
                                            <li>
                                                <a href="{{ route('admin.officialloan.show', $item->id) }}">
                                                    <i class="fa fa-eye"></i> @lang('Show')
                                                 </a>
                                            </li>
                                            <li>
                                                <button class="dropdown-item text-danger confirmationBtn"
                                                    data-question="@lang('Are you sure to remove this data from this list?')"
                                                    data-action="{{ route('admin.officialloan.destroy', $item->id) }}">
                                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ $officialloans->firstItem() + $loop->index }} </td>
                                <td> {{ (Date('d-m-Y', strtotime($item->date))) }}</td>
                                <td> {{ $item->title }} </td>
                                <td> {{ optional($item->month)->name }} - {{ optional($item->year)->name }} </td>
                                <td> {{ optional($item->paymentmethod)->name }} </td>
                                <td> {{ optional($item->account)->title }} </td>
                                <td> {{ (number_format($item->amount)) }}</td>
                                <td> {{ (number_format($item->interest)) }}</td>
                                <td> {{ (number_format($item->total_amount)) }}</td>
                                <td> {{ (number_format($item->monthly_settlement)) }}</td>
                                <td> {{ $paidamount += (0 + $item->payments_sum_amount) }}</td>
                                <td> {{ $unpaidamount += $item->total_amount - (0 + $item->payments_sum_amount) }}</td>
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
                    <tfoot>
                        <tr>
                            <th colspan="7">@lang('Total')</th>
                            <td> {{ (number_format($officialloans->sum('amount'))) }}</td>
                            <td> {{ (number_format($officialloans->sum('interest'))) }}</td>
                            <td> {{ (number_format($officialloans->sum('total_amount'))) }}</td>
                            <td></td>
                            <td> {{ number_format($paidamount) }}</td>
                            <td> {{ number_format($unpaidamount) }}</td>
                            <td></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>

{{ $officialloans->links() }}
