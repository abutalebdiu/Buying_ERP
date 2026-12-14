{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('Date')</th>
                            <th>@lang('Customer')</th>
                            <th>@lang('Payment Method')</th>
                            <th>@lang('Account')</th>
                            <th>@lang('Amount')</th>
                            <th>@lang('Less Amount')</th>
                            <th>@lang('Total Amount')</th>
                            <th>@lang('Note')</th>
                            <th>@lang('Entry User')</th>

                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customerduepayments as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.customerduepayment.edit', $item->id) }}">
                                                    <i class="bi bi-pencil"></i> @lang('Edit')
                                                </a>
                                            </li>
                                            <li>
                                                <button class="dropdown-item text-danger confirmationBtn"
                                                    data-question="@lang('Are you sure to remove this data from this list?')"
                                                    data-action="{{ route('admin.customerduepayment.destroy', $item->id) }}">
                                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ ($loop->iteration) }} </td>
                                <td> {{ (Date('d-m-Y',strtotime($item->date))) }}</td>
                                <td class="text-start"> {{ optional($item->customer)->name }} </td>
                                <td> {{ optional($item->paymentmethod)->name }} </td>
                                <td  class="text-wrap"> {{ optional($item->account)->title }} </td>
                                <td> {{ (number_format($item->amount, 2, '.', ',')) }}</td>
                                <td> {{ (number_format($item->less_amount, 2, '.', ',')) }}</td>
                                <td> {{ (number_format($item->total_amount, 2, '.', ',')) }}</td>
                                <td  class="text-wrap"> {{ $item->note }}</td>
                                <td> {{ optional($item->entryuser)->name }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="6">@lang('Total')</th>
                            <th>{{ (number_format($customerduepayments->sum('amount'), 2, '.', ',')) }}</th>
                            <th>{{ (number_format($customerduepayments->sum('less_amount'), 2, '.', ',')) }}</th>
                            <th>{{ (number_format($customerduepayments->sum('total_amount'), 2, '.', ',')) }}</th>
                            <th colspan="2"></th>
                        </tr>
                    </tfoot>
                </table>

{{ $customerduepayments->links() }}
