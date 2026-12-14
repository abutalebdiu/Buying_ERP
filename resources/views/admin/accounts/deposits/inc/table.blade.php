{{-- The deposit table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Date')</th>
            <th>@lang('TNX No')</th>
            <th>@lang('Payment Method')</th>
            <th>@lang('Mother Account')</th>
            <th>@lang('Amount')</th>
            <th>@lang('Note')</th>
            <th>@lang('Entry User')</th>
            <th>@lang('Entry At')</th>
        </tr>
    </thead>
    <tbody>
        @forelse($deposits as $item)
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="{{ route('admin.deposit.edit', $item->id) }}">
                                    <i class="bi bi-pencil"></i> @lang('Edit')
                                </a>
                            </li>
                            <li>
                                {{-- admin.deposit.destroy existed and worked, but
                                     nothing linked it. It removes the ledger row
                                     with the deposit, so the account balance
                                     comes back. --}}
                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                    data-question="@lang('Are you sure to remove this deposit? Its ledger entry is removed with it and the account balance is adjusted back.')"
                                    data-action="{{ route('admin.deposit.destroy', $item->id) }}">
                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                </button>
                            </li>
                        </ul>
                    </div>
                </td>
                <td> {{ $deposits->firstItem() + $loop->index }} </td>
                <td> {{ $item->date }} </td>
                {{-- Written in the same case as the controller's with(), otherwise
                     Eloquent misses the eager-loaded relation and lazy-loads it. --}}
                <td> {{ $item->tnx_no }} </td>
                <td> {{ optional($item->paymentmethod)->name }} </td>
                <td> {{ optional($item->account)->title }} </td>
                <td> {{ number_format($item->amount) }}</td>
                <td class="text-wrap"> {{ $item->note }}</td>
                <td> {{ optional($item->entryuser)->name }}</td>
                <td> {{ optional($item->created_at)?->format('d M, Y h:i A') }}</td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            {{-- The filtered total, not this page's. --}}
            <td></td>
            <td colspan="5" class="text-end">@lang('Total')</td>
            <td>{{ number_format($totalAmount) }}</td>
            <td colspan="3"></td>
        </tr>
    </tfoot>
</table>

{{ $deposits->links() }}
