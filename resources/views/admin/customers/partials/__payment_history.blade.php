{{--
    One tab of the customer statement. Rendered by the full page on first load
    and returned on its own by ManageCustomerController::statement() when the
    tab is opened, so it must not depend on anything outside $data.
--}}
                        <table class="table table-bordered table-hover table-striped">
                            <thead>
                                <tr>
                                    <th>@lang('SL')</th>
                                    <th>@lang('Tnx No')</th>
                                    <th>@lang('Order No')</th>
                                    <th>@lang('Payment Method')</th>
                                    <th>@lang('Account')</th>
                                    <th>@lang('Advance Amount')</th>
                                    <th>@lang('Less Amount')</th>
                                    <th>@lang('of which VAT')</th>
                                    <th>@lang('of which AIT')</th>
                                    <th>@lang('Pay Amount')</th>
                                    <th>@lang('Total Amount')</th>
                                    <th>@lang('Date')</th>
                                    <th>@lang('Entry By')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($orderpayments as $item)
                                    <tr>
                                        <td> {{ $loop->iteration }} </td>
                                        <td> {{ $item->tnx_no }} </td>
                                        <td> {{ $item->order?->invoice_no ?: $item->order?->oid }} </td>
                                        <td> {{ optional($item->paymentmethod)->name }}</td>
                                        <td> {{ optional($item->account)->title }}</td>
                                        <td> {{ number_format($item->advance_amount, 2) }} </td>
                                        <td> {{ number_format($item->less_amount, 2) }} </td>
                                        <td> {{ number_format((float) $item->vat_deducted_amount, 2) }} </td>
                                        <td> {{ number_format((float) $item->ait_deducted_amount, 2) }} </td>
                                        <td> {{ number_format($item->amount, 2) }} </td>
                                        <td> {{ number_format($item->total_amount, 2) }} </td>
                                        <td> {{ $item->date ?? $item->created_at->format('d-m-Y H:i:s') }}</td>
                                        <td>{{ optional($item->entryuser)->name }}</td>

                                    </tr>
                                @empty
                                    <tr>
                                        <td class="text-center text-muted" colspan="100%">{{ __($emptyMessage) }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="5" class="text-end">Total</th>
                                    <th>{{ number_format($orderpayments->sum('advance_amount'), 2, '.', ',') }}</th>
                                    <th>{{ number_format($orderpayments->sum('less_amount'), 2, '.', ',') }}</th>
                                    <th>{{ number_format($orderpayments->sum('vat_deducted_amount'), 2, '.', ',') }}</th>
                                    <th>{{ number_format($orderpayments->sum('ait_deducted_amount'), 2, '.', ',') }}</th>
                                    <th>{{ number_format($orderpayments->sum('amount'), 2, '.', ',') }}</th>
                                    <th>{{ number_format($orderpayments->sum('total_amount'), 2, '.', ',') }}</th>
                                    <th></th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table><!-- table end -->
