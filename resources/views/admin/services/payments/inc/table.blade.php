{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Date')</th>
            <th>@lang('Tnx No')</th>
            <th>@lang('Customer')</th>
            <th>@lang('Service Bill')</th>
            <th>@lang('Billed Month')</th>
            <th>@lang('Account')</th>
            <th class="text-end">@lang('Amount')</th>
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
                                <li><a class="dropdown-item" href="{{ route('admin.serviceinvoicepayment.show', $item->id) }}"><i class="fa fa-eye"></i> @lang('Show')</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.serviceinvoicepayment.edit', $item->id) }}"><i class="fa fa-edit"></i> @lang('Edit')</a></li>
                            <li>
                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                    data-question="@lang('Remove this payment? The account balance and the amount due are recalculated.')"
                                    data-action="{{ route('admin.serviceinvoicepayment.destroy', $item->id) }}">
                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                </button>
                            </li>
                        </ul>
                    </div>
                </td>
                <td>{{ $payments->firstItem() + $loop->index }}</td>
                <td>{{ $item->date }}</td>
                <td>{{ $item->tnx_no }}</td>
                <td>{{ $item->customer?->company_name ?: $item->customer?->name }}</td>
                <td>{{ $item->serviceinvoice?->invoice_no }}<small class="d-block text-muted">{{ \Illuminate\Support\Str::limit($item->note, 40) }}</small></td>
                <td>{{ trim($item->serviceinvoice?->month?->name . ' ' . $item->serviceinvoice?->year?->name) ?: __('One Call') }}</td>
                <td>{{ $item->account?->title }}<small class="d-block text-muted">{{ $item->paymentmethod?->name }}</small></td>
                <td class="text-end">{{ number_format($item->amount, 2) }}</td>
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
        </tr>
    </tfoot>
</table>

{{ $payments->links() }}
