{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Date')</th>
            <th>@lang('Tnx No')</th>
            <th>@lang('Employee')</th>
            <th>@lang('Salary Month')</th>
            <th>@lang('Payment Method')</th>
            <th>@lang('Account')</th>
            <th class="text-end">@lang('Amount')</th>
            <th>@lang('Status')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($histories as $item)
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="{{ route('admin.salarypaymenthistory.edit', $item->id) }}"><i class="fa fa-edit"></i> @lang('Edit')</a></li>
                            <li>
                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                    data-question="@lang('Remove this payment? The account balance and the amount due are recalculated.')"
                                    data-action="{{ route('admin.salarypaymenthistory.destroy', $item->id) }}">
                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                </button>
                            </li>
                        </ul>
                    </div>
                </td>
                <td>{{ $histories->firstItem() + $loop->index }}</td>
                <td>{{ $item->date ?: $item->created_at?->format('Y-m-d') }}</td>
                <td>{{ $item->invoice_no }}</td>
                <td>{{ $item->employee?->name }}</td>
                <td>{{ trim($item->salarygenerate?->month?->name . ' ' . $item->salarygenerate?->year?->name) ?: '—' }}</td>
                <td>{{ $item->paymentmethod?->name }}</td>
                <td>{{ $item->account?->title }}</td>
                <td class="text-end">{{ number_format($item->amount, 2) }}</td>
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
            <th></th>
        </tr>
    </tfoot>
</table>

{{ $histories->links() }}
