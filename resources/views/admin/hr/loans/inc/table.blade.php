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
                            <th>@lang('Interest')</th>
                            <th>@lang('Total Amount')</th>
                            <th>@lang('Monthly Installment')</th>
                            <th>@lang('Note')</th>
                            <th>@lang('Status')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($loans as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            {{-- A return is booked against one named loan, so the
                                            loan is chosen here rather than on the return form. --}}
                                            <li>
                                                <a href="{{ route('admin.loanreturn.create', ['loan_id' => $item->id]) }}"
                                                    class="dropdown-item text-success"><i class="bi bi-arrow-return-left"></i> {{ __('Record Return') }}</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('admin.loan.edit', $item->id) }}"
                                                    class="dropdown-item"><i class="bi bi-pencil"></i> {{ __('Edit') }}</a>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ $loans->firstItem() + $loop->index }} </td>
                                <td> {{ $item->date }}</td>
                                <td> {{ optional($item->employee)->name }} </td>
                                <td> {{ optional($item->month)->name }} - {{ optional($item->yearname)->name }} </td>
                                <td> {{ optional($item->paymentmethod)->name }} </td>
                                <td> {{ optional($item->account)->title }} </td>
                                <td> {{ number_format($item->amount) }}</td>
                                <td> {{ number_format($item->interest) }}</td>
                                <td> {{ number_format($item->total_amount) }}</td>
                                <td> {{ number_format($item->monthly_settlement) }}</td>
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

{{ $loans->links() }}
