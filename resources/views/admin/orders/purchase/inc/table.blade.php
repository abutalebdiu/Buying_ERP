{{-- The purchase table alone, for the ajax endpoint. --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('PID')</th>
            <th>@lang('R. Invoice No')</th>
            <th>@lang('Date')</th>
            <th>@lang('Supplier')</th>
            <th>@lang('Total QTY')</th>
            <th>@lang('Sub Total')</th>
            <th>@lang('Discount')</th>
            <th>@lang('AIT')</th>
            <th>@lang('VAT')</th>
            <th>@lang('Transport Cost')</th>
            <th>@lang('Total Amount')</th>
            <th>@lang('Return')</th>
            <th>@lang('Paid')</th>
            <th>@lang('Due')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Payment Status')</th>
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
                            <li>
                                <a href="{{ route('admin.purchase.edit', $item->id) }}">
                                    <i class="fa fa-edit"></i> @lang('Edit')
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.purchase.show', $item->id) }}">
                                    <i class="fa fa-eye"></i> @lang('Show')
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.purchase.invoice.print', $item->id) }}">
                                    <i class="fa fa-print"></i> @lang('Print')
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.purchasereturn.create') }}?purchase_id={{ $item->id }}">
                                    <i class="fa fa-undo" aria-hidden="true"></i> @lang('Return')
                                </a>
                            </li>
                            <li>
                                <button class="dropdown-item text-danger confirmationBtn"
                                    data-question="@lang('Are you sure to remove this data from this list?')"
                                    data-action="{{ route('admin.purchase.destroy', $item->id) }}">
                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                </button>
                            </li>
                        </ul>
                    </div>
                </td>
                <td> {{ $orders->firstItem() + $loop->index }} </td>
                <td> <a href="{{ route('admin.purchase.show', $item->id) }}">{{ $item->pid }}</a> </td>
                <td> {{ $item->reference_invoice_no }} </td>
                <td> {{ $item->date }} </td>
                <td> {{ $item->supplier?->company_name ?: $item->supplier?->name }}</td>
                {{-- Eager sum. Never guard an aggregate alias with ?? — withSum
                     returns NULL for a purchase with no detail rows, and ?? would
                     fall through and lazy-load, one query per row. --}}
                <td> {{ 0 + $item->purchasedetail_sum_qty }}</td>
                <td> {{ number_format($item->sub_total, 2) }}</td>
                <td> {{ number_format($item->discount, 2) }}</td>
                <td> {{ number_format($item->ait, 2) }}</td>
                <td> {{ number_format($item->vat, 2) }}</td>
                <td> {{ number_format($item->transport_cost, 2) }}</td>
                <td> {{ number_format($item->totalamount, 2) }}</td>
                <td> {{ number_format($item->return_amount, 2) }}</td>
                <td> {{ number_format($item->paid_amount, 2) }}</td>
                <td> {{ number_format($item->order_due, 2) }}</td>
                <td> {{ optional($item->entryuser)->name }}</td>
                <td>
                    <span class="btn btn-{{ statusButton($item->payment_status) }} btn-sm">{{ $item->payment_status }}</span>
                </td>
                <td>
                    <span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span>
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
            <td colspan="12" class="text-end">@lang('Total')</td>
            <td>{{ number_format($totalAmount, 2) }}</td>
            <td colspan="2"></td>
            <td>{{ number_format($totalDue, 2) }}</td>
            <td colspan="3"></td>
        </tr>
    </tfoot>
</table>

{{ $orders->links() }}
