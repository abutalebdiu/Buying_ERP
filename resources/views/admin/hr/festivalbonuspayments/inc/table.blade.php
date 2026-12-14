<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('TNX No')</th>
            <th>@lang('Date')</th>
            <th>@lang('Employee')</th>
            <th>@lang('Occasion')</th>
            <th>@lang('Payment Method')</th>
            <th>@lang('Account')</th>
            <th>@lang('Amount')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($payments as $item)
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a href="{{ route('admin.festivalbonuspayment.edit', $item->id) }}"
                                    class="dropdown-item"><i class="bi bi-pencil"></i> {{ __('Edit') }}</a>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                    data-question="@lang('Delete this payment? The ledger entry is reversed with it.')"
                                    data-action="{{ route('admin.festivalbonuspayment.destroy', $item->id) }}"><i class="bi bi-trash"></i> {{ __('Remove') }}</button>
                            </li>
                        </ul>
                    </div>
                </td>
                <td>{{ $payments->firstItem() + $loop->index }}</td>
                <td>{{ $item->tnx_no }}</td>
                <td>{{ $item->date }}</td>
                <td>{{ optional($item->employee)->name }}</td>
                <td>{{ optional(optional($item->detail)->festivalbonus)->name }}</td>
                <td>{{ optional($item->paymentmethod)->name }}</td>
                <td>{{ optional($item->account)->title }}</td>
                <td class="num">{{ number_format((float) $item->amount, 2) }}</td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td colspan="8" class="text-end">@lang('Total')</td>
            <td class="num">{{ number_format((float) $totalAmount, 2) }}</td>
        </tr>
    </tfoot>
</table>

{{ $payments->links() }}
