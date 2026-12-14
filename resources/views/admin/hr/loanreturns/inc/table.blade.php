{{-- Money coming back in, so these rows credit the account — the mirror of the
     loan's own debit. --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Invoice')</th>
            <th>@lang('Date')</th>
            <th>@lang('Employee ID')</th>
            <th>@lang('Employee')</th>
            <th>@lang('Against Loan')</th>
            <th>@lang('Payment Method')</th>
            <th>@lang('Account')</th>
            <th>@lang('Amount')</th>
            <th>@lang('Note')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($loanreturns as $item)
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a href="{{ route('admin.loanreturn.show', $item->id) }}"
                                    class="dropdown-item"><i class="bi bi-eye"></i> {{ __('View') }}</a>
                            </li>
                            <li>
                                <a href="{{ route('admin.loanreturn.edit', $item->id) }}"
                                    class="dropdown-item"><i class="bi bi-pencil"></i> {{ __('Edit') }}</a>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                    data-question="@lang('Delete this return? The money will be taken back out of the account.')"
                                    data-action="{{ route('admin.loanreturn.destroy', $item->id) }}"><i class="bi bi-trash"></i> {{ __('Delete') }}</button>
                            </li>
                        </ul>
                    </div>
                </td>
                <td>{{ $loanreturns->firstItem() + $loop->index }}</td>
                <td>{{ $item->invoice_no }}</td>
                <td>{{ $item->date }}</td>
                <td>{{ optional($item->employee)->emp_id }}</td>
                <td>{{ optional($item->employee)->name }}</td>
                <td>{{ optional($item->loan)->invoice_no ?: '—' }}</td>
                <td>{{ optional($item->paymentmethod)->name }}</td>
                <td>{{ optional($item->account)->title }}</td>
                <td class="num text-success">{{ number_format((float) $item->amount, 2) }}</td>
                <td>{{ $item->note }}</td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">@lang('No loan returns recorded.')</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td colspan="9" class="text-end">@lang('Total Returned')</td>
            <td class="num">{{ number_format((float) $totalAmount, 2) }}</td>
            <td></td>
        </tr>
    </tfoot>
</table>

{{ $loanreturns->links() }}
