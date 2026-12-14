{{--
    The expense table on its own, so the ajax endpoint can return just this.
    Rendered both by view.blade.php on a full page load and by the JSON
    response on every filter, page-size or pagination change.
--}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th rowspan="2">@lang('Action')</th>
            <th rowspan="2">@lang('SL')</th>
            <th rowspan="2">@lang('Date')</th>
            <th rowspan="2">@lang('Invoice No')</th>
            <th rowspan="2">@lang('Voucher No')</th>
            <th rowspan="2">@lang('Note')</th>
            <th rowspan="2">@lang('Category')</th>
            <th rowspan="2">@lang('Expense By')</th>
            <th rowspan="2">@lang('Order ID')</th>
            <th rowspan="2">@lang('Expense Amount')</th>
            <th colspan="3" class="text-center">@lang('Payment')</th>
            <th rowspan="2">@lang('Entry By')</th>
            <th rowspan="2">@lang('Status')</th>
        </tr>
        <tr>
            <th>@lang('Advance Amount')</th>
            <th>@lang('Account Amount')</th>
            <th>@lang('Total Amount')</th>
        </tr>
    </thead>
    <tbody>
        @forelse($expenses as $item)
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="{{ route('admin.expense.show', $item->id) }}">
                                    <i class="fa fa-eye"></i> @lang('Show')
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('admin.expense.edit', $item->id) }}">
                                    <i class="fa fa-edit"></i> @lang('Edit')
                                </a>
                            </li>

                            @if ($item->approval_status === 'Approved' && $item->status === 'Unpaid')
                                <li>
                                    <a class="dropdown-item text-success" href="{{ route('admin.expense.pay', $item->id) }}">
                                        <i class="fa fa-money-bill"></i> @lang('Pay')
                                    </a>
                                </li>
                            @endif

                            {{-- Only an employee submission awaiting review can be acted on --}}
                            @if ($item->approval_status === 'Pending')
                                <li>
                                    <button type="submit" form="approve-{{ $item->id }}" class="dropdown-item text-success">
                                        <i class="fa fa-check"></i> @lang('Approve')
                                    </button>
                                </li>
                                <li>
                                    <button type="submit" form="reject-{{ $item->id }}" class="dropdown-item text-danger">
                                        <i class="fa fa-times"></i> @lang('Reject')
                                    </button>
                                </li>
                            @endif

                            <li>
                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                    data-question="@lang('Are you sure to remove this expense? Its line items, payment history and ledger entry are removed with it.')"
                                    data-action="{{ route('admin.expense.destroy', $item->id) }}">
                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                </button>
                            </li>
                        </ul>
                    </div>
                </td>
                <td> {{ $expenses->firstItem() + $loop->index }} </td>
                <td> {{ $item->date }}</td>
                <td> {{ $item->invoice_no }} </td>
                <td> {{ $item->voucher_no }} </td>
                <td class="text-wrap"> {{ $item->note }} </td>
                <td class="text-wrap"> {{ optional($item->category)->name }} </td>

                {{-- expense_by is a varchar holding either an employee id (admin
                     form) or a name (older employee submissions). The accessor
                     resolves both — printing the raw column showed a bare id. --}}
                <td class="text-wrap"> {{ $item->expense_by_name }}</td>

                <td> {{ optional($item->order)->invoice_no }}</td>
                <td> {{ number_format($item->total_amount, 0) }}</td>

                {{-- Eager sums. Never guard these with ?? — withSum returns NULL
                     when a row has no payments, and ?? would fall through and
                     lazy-load the relation, one query per row. --}}
                <td> {{ number_format(0 + $item->payment_advance, 0) }}</td>
                <td> {{ number_format(0 + $item->payment_amount, 0) }}</td>
                <td> {{ number_format(0 + $item->payment_total, 0) }}</td>

                <td> {{ optional($item->entryuser)->name }}</td>
                <td>
                    <span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span>

                    @if ($item->approval_status && $item->approval_status !== 'Approved')
                        <span class="badge bg-{{ $item->approval_status === 'Pending' ? 'warning' : 'danger' }}">
                            {{ __($item->approval_status) }}
                        </span>
                    @endif

                    @if ($item->employee_id)
                        <small class="d-block text-muted">
                            @lang('by') {{ optional($item->employee)->name }}
                        </small>
                    @endif
                </td>
            </tr>

            {{-- Kept outside the row: a form cannot be nested inside a table cell's
                 dropdown and still submit reliably, so the menu buttons target these. --}}
            @if ($item->approval_status === 'Pending')
                <form id="approve-{{ $item->id }}" action="{{ route('admin.expense.approve', $item->id) }}"
                      method="POST" class="d-none">@csrf</form>
                <form id="reject-{{ $item->id }}" action="{{ route('admin.expense.reject', $item->id) }}"
                      method="POST" class="d-none">@csrf</form>
            @endif
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            {{-- The filtered total, not the current page's — the page size is a
                 display choice and must not change what the total means. --}}
            <td></td>
            <td colspan="8" class="text-end">@lang('Total')</td>
            <td>{{ number_format($totalAmount, 0) }}</td>
            <td colspan="5"></td>
        </tr>
    </tfoot>
</table>

{{ $expenses->links() }}
