{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Date')</th>
            <th>@lang('Invoice No')</th>
            <th>@lang('Expense Voucher')</th>
            <th>@lang('Payment Type')</th>
            <th>@lang('Advance Amount')</th>
            <th>@lang('Account Amount')</th>
            <th>@lang('Total Amount')</th>
            <th>@lang('Payment Method')</th>
            <th>@lang('Account')</th>
            <th>@lang('Status')</th>
        </tr>
    </thead>
    <tbody>
        @forelse($expensespaymenthistories as $item)
            <tr>
                <td>
                    @if ($item->expense_id)
                        <div class="btn-group">
                            <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                <i class="fa-solid fa-ellipsis-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                {{-- This row is derived, so it is not editable here. The way to
                                change what an expense cost is to edit the expense, which
                                restates this row and its ledger entry together. --}}
                                    <li>
                                        <a class="dropdown-item"
                                            href="{{ route('admin.expense.edit', $item->expense_id) }}"><i class="fa fa-edit"></i> @lang('Edit Expense')</a>
                                    </li>
                            </ul>
                        </div>
                    @endif
                </td>
                <td> {{ $expensespaymenthistories->firstItem() + $loop->index }} </td>
                <td> {{ optional($item->expense)->date }}</td>
                <td> {{ $item->ex_invoice_no }}</td>
                <td> {{ optional($item->expense)->voucher_no }}</td>
                <td> {{ $item->payment_type }}</td>
                <td> {{ number_format((float) $item->advance_amount, 2) }}</td>
                <td> {{ number_format((float) $item->amount, 2) }}</td>
                <td> {{ number_format((float) $item->total_amount, 2) }}</td>
                <td> {{ optional($item->paymentmethod)->name }}</td>
                <td> {{ optional($item->account)->title }}</td>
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
            {{-- The filtered total, not the current page's. --}}
            <td></td>
            <td colspan="7" class="text-end">@lang('Total')</td>
            <td>{{ number_format((float) $totalAmount, 2) }}</td>
            <td colspan="3"></td>
        </tr>
    </tfoot>
</table>

{{ $expensespaymenthistories->links() }}
