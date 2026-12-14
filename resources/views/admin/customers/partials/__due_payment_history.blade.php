{{--
    One tab of the customer statement. Rendered by the full page on first load
    and returned on its own by ManageCustomerController::statement() when the
    tab is opened, so it must not depend on anything outside $data.
--}}
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-striped">
                                <thead>
                                    <tr>
                                        <th>@lang('Action')</th>
                                        <th>@lang('SL')</th>
                                        <th>@lang('Date')</th>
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
                                                @if (adminCan('admin.customerduepayment.edit'))
                                                    <div class="btn-group">
                                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end">
                                                                <li>
                                                                    <a class="dropdown-item" href="{{ route('admin.customerduepayment.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                                                                </li>
                                                        </ul>
                                                    </div>
                                                @endif
                                            </td>
                                            <td> {{ $loop->iteration }} </td>
                                            <td> {{ $item->date }}</td>
                                            <td> {{ optional($item->paymentmethod)->name }} </td>
                                            <td> {{ optional($item->account)->title }} </td>
                                            <td> {{ number_format($item->amount, 2, '.', ',') }}</td>
                                            <td> {{ number_format($item->less_amount, 2, '.', ',') }}</td>
                                            <td> {{ number_format($item->total_amount, 2, '.', ',') }}</td>
                                            <td> {{ $item->note }}</td>
                                            <td> {{ optional($item->entryuser)->name }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td class="text-center text-muted" colspan="100%">{{ __($emptyMessage) }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="5" class="text-end">@lang('Total')</th>
                                        <th>{{ number_format($customerduepayments->sum('amount'), 2, '.', ',') }}</th>
                                        <th>{{ number_format($customerduepayments->sum('less_amount'), 2, '.', ',') }}</th>
                                        <th>{{ number_format($customerduepayments->sum('total_amount'), 2, '.', ',') }}</th>
                                        <th colspan="2"></th>
                                    </tr>
                                </tfoot>
                            </table><!-- table end -->
                        </div>
