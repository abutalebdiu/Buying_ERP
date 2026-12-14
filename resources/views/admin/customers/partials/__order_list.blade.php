{{--
    One tab of the customer statement. Rendered by the full page on first load
    and returned on its own by ManageCustomerController::statement() when the
    tab is opened, so it must not depend on anything outside $data.
--}}
                        <table class="table table-bordered table-hover table-striped">
                            <thead>
                                <tr>
                                    <th>@lang('SL')</th>
                                    <th>@lang('Invoice')</th>
                                    <th>@lang('Date')</th>
                                    <th>@lang('Total QTY')</th>
                                    <th>@lang('Purchase Amount')</th>
                                    <th>@lang('Sub Total')</th>
                                    <th>@lang('Discount')</th>
                                    <th>@lang('AIT')</th>
                                    <th>@lang('VAT')</th>
                                    <th>@lang('Total Amount')</th>
                                    <th>@lang('Return Amount')</th>
                                    <th>@lang('Net Amount')</th>
                                    <th>@lang('Due Amount')</th>
                                    <th>@lang('Payment Status')</th>
                                    <th>@lang('Profit')</th>
                                    <th>@lang('Reference')</th>
                                    <th>@lang('Commission')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($orders as $item)
                                    <tr>
                                        <td> {{ $loop->iteration }} </td>
                                        <td>
                                            @if (adminCan('admin.order.show'))
                                                <a href="{{ route('admin.order.show', $item->id) }}">{{ $item->invoice_no ?: $item->oid }}</a>
                                            @else
                                                {{ $item->invoice_no ?: $item->oid }}
                                            @endif
                                        </td>
                                        <td> {{ $item->date }} </td>
                                        <td> {{ $item->orderdetail->sum('qty') }}</td>
                                        <td> {{ number_format($item->purchase_amount, 2, '.', ',') }}</td>
                                        <td> {{ number_format($item->sub_total, 2, '.', ',') }}</td>
                                        <td> {{ number_format($item->discount_amount, 2, '.', ',') }}</td>
                                        <td> {{ number_format($item->ait_amount, 2, '.', ',') }}</td>
                                        <td> {{ number_format($item->vat_amount, 2, '.', ',') }}</td>
                                        <td> {{ number_format($item->totalamount, 2, '.', ',') }}</td>
                                        <td> {{ number_format($item->return_amount, 2, '.', ',') }}</td>
                                        <td> {{ number_format($item->net_amount, 2, '.', ',') }}</td>
                                        <td> {{ number_format($item->order_due, 2, '.', ',') }}</td>
                                        <td>
                                            <span
                                                class="btn btn-{{ statusButton($item->payment_status) }} btn-sm">{{ $item->payment_status }}</span>
                                        </td>
                                        <td>
                                            {{ number_format((float) $item->profit, 2) }}
                                        </td>
                                        <td>
                                            {{ optional($item->reference)->name }}
                                        </td>
                                        <td>
                                            @if ((float) $item->commission_amount)
                                                {{ $item->commission_amount }} ({{ $item->commission }}%)
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="text-center text-muted" colspan="100%">{{ __($emptyMessage) }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-end">@lang('Total')</th>
                                    <th>{{ (float) $orders->sum(fn ($o) => $o->orderdetail->sum('qty')) }}</th>
                                    <th>{{ number_format($orders->sum('purchase_amount'), 2) }}</th>
                                    <th>{{ number_format($orders->sum('sub_total'), 2) }}</th>
                                    <th>{{ number_format($orders->sum('discount_amount'), 2) }}</th>
                                    <th>{{ number_format($orders->sum('ait_amount'), 2) }}</th>
                                    <th>{{ number_format($orders->sum('vat_amount'), 2) }}</th>
                                    <th>{{ number_format($orders->sum('totalamount'), 2) }}</th>
                                    <th>{{ number_format($orders->sum('return_amount'), 2) }}</th>
                                    <th>{{ number_format($orders->sum('net_amount'), 2) }}</th>
                                    <th>{{ number_format($orders->sum('order_due'), 2) }}</th>
                                    <th></th>
                                    <th>{{ number_format($orders->sum('profit'), 2) }}</th>
                                    <th></th>
                                    <th>{{ number_format($orders->sum('commission_amount'), 2) }}</th>
                                </tr>
                            </tfoot>
                        </table><!-- table end -->
