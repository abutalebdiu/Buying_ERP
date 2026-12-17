{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Tnx No')</th>
            <th>@lang('Date')</th>
            <th>{{ __($label) }}</th>
            <th>@lang('Type')</th>
            <th class="text-end">@lang('Amount')</th>
            <th>@lang('Payment Method')</th>
            <th>@lang('Account')</th>
            <th>@lang('Note')</th>
            <th>@lang('Entry By')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($settlements as $item)
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item" href="{{ route($prefix . '.edit', $item->id) }}">
                                    <i class="bi bi-pencil"></i> @lang('Edit')
                                </a>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                    data-question="@lang('Are you sure to remove this settlement? Balances will be recalculated.')"
                                    data-action="{{ route($prefix . '.destroy', $item->id) }}">
                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                </button>
                            </li>
                        </ul>
                    </div>
                </td>
                <td>{{ $settlements->firstItem() + $loop->index }}</td>
                <td>{{ $item->tnx_no }}</td>
                <td>{{ $item->date }}</td>
                <td>{{ $item->user?->company_name ?: $item->user?->name }}</td>
                <td>
                    <span class="badge bg-{{ $item->type === 'Plus' ? 'success' : 'danger' }}">{{ __($types[$item->type ?? ''] ?? $item->type) }}</span>
                </td>
                <td class="text-end">{{ number_format($item->amount, 2) }}</td>
                <td>{{ $item->paymentmethod?->name }}</td>
                <td>{{ $item->account?->title }}</td>
                <td>{{ $item->note }}</td>
                <td>{{ $item->entryuser?->name }}</td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        {{-- Totals of everything the filters match, not just this page. The two
             directions are never added together. --}}
        @foreach ($types as $type => $text)
            <tr>
                <th colspan="6" class="text-end">{{ __($text) }}</th>
                <th class="text-end">{{ number_format($totals[$type], 2) }}</th>
                <th colspan="4"></th>
            </tr>
        @endforeach
    </tfoot>
</table>

{{ $settlements->links() }}
