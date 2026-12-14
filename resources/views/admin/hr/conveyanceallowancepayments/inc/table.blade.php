{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Date')</th>
            <th>@lang('Tnx No')</th>
            <th>@lang('Employee')</th>
            <th>@lang('Month')</th>
            <th>@lang('Payment Method')</th>
            <th>@lang('Account')</th>
            <th class="text-end">@lang('Amount')</th>
            <th>@lang('Note')</th>
            <th>@lang('Status')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($conveyanceallowancepayments as $item)
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="{{ route('admin.conveyanceallowancepayment.edit', $item->id) }}"><i class="fa fa-edit"></i> @lang('Edit')</a></li>
                            <li>
                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                    data-question="@lang('Remove this payment? The account balance and the amount due are recalculated.')"
                                    data-action="{{ route('admin.conveyanceallowancepayment.destroy', $item->id) }}">
                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                </button>
                            </li>
                        </ul>
                    </div>
                </td>
                <td>{{ $conveyanceallowancepayments->firstItem() + $loop->index }}</td>
                <td>{{ $item->date }}</td>
                <td>{{ $item->tnx_no }}</td>
                <td>{{ $item->employee?->name }}</td>
                <td>{{ trim($item->month?->name . ' ' . $item->conveyanceallowance?->yearname?->name) }}</td>
                <td>{{ $item->paymentmethod?->name }}</td>
                <td>{{ $item->account?->title }}</td>
                <td class="text-end">{{ number_format($item->amount, 2) }}</td>
                <td>{{ $item->note }}</td>
                <td><span class="badge bg-{{ statusButton($item->status) }}">{{ __($item->status) }}</span></td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            {{-- Every matching payment, not only the page shown. --}}
            <th></th>
            <th colspan="7" class="text-end">@lang('Total')</th>
            <th class="text-end">{{ number_format($totalAmount, 2) }}</th>
            <th colspan="2"></th>
        </tr>
    </tfoot>
</table>

{{ $conveyanceallowancepayments->links() }}
