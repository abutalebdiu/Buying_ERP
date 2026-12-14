{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped align-middle">
    <thead>
        <tr>
            <th class="text-end">@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Cheque')</th>
            <th>@lang('Date')</th>
            <th>@lang('In / Out')</th>
            <th>@lang('Party')</th>
            <th>@lang('For')</th>
            <th>@lang('Account')</th>
            <th class="text-end">@lang('Amount')</th>
            <th>@lang('Status')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($cheques as $item)
            <tr @class(['table-danger' => $item->awaiting_reversal])>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            @foreach ([
                                ['deposit', 'Deposit', 'bi-bank', 'outline-info'],
                                ['clear', 'Cleared', 'bi-check2-circle', 'outline-success'],
                                ['bounce', 'Bounced', 'bi-x-circle', 'outline-danger'],
                                ] as [$action, $label, $icon, $tone])
                                @if ($item->allows($action))
                                    <li>
                                        <form action="{{ route('admin.cheque.' . $action, $item->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="dropdown-item"
                                                @if ($action === 'bounce')
                                                    onclick="return confirm('{{ __('Bouncing reverses the payment behind this cheque. Continue?') }}')"
                                                @endif><i class="bi {{ $icon }}"></i> {{ __($label) }}</button>
                                        </form>
                                    </li>
                                @endif
                            @endforeach
                            @if ($item->awaiting_reversal)
                                <li>
                                    <form action="{{ route('admin.cheque.settled', $item->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="dropdown-item"><i class="bi bi-check-all"></i> @lang('The payment has been removed')</button>
                                    </form>
                                </li>
                            @endif
                            <li>
                                <a href="{{ route('admin.cheque.show', $item->id) }}" class="dropdown-item"><i class="bi bi-eye"></i> @lang('Details')</a>
                            </li>
                        </ul>
                    </div>
                </td>
                <td>{{ $cheques->firstItem() + $loop->index }}</td>
                <td>
                    <a href="{{ route('admin.cheque.show', $item->id) }}">{{ $item->cheque_no }}</a>
                    @if ($item->bank_name)
                        <small class="text-muted d-block">{{ $item->bank_name }}</small>
                    @endif
                </td>
                <td class="text-nowrap">{{ $item->cheque_date?->format('d M Y') }}</td>
                <td>
                    <span class="badge bg-{{ $item->direction === 'out' ? 'secondary' : 'primary' }}">
                        {{ $item->direction === 'out' ? __('Out') : __('In') }}
                    </span>
                </td>
                <td>{{ $item->partyName() ?: '—' }}</td>
                <td><small>{{ $item->moduletype?->name ?: '—' }}</small></td>
                <td>{{ $item->account?->title ?: '—' }}</td>
                <td class="text-end">{{ number_format((float) $item->amount, 2) }}</td>
                <td>
                    <span class="badge bg-{{ $item->statusTone() }}">{{ __($item->status) }}</span>
                    @if ($item->awaiting_reversal)
                        <small class="d-block text-danger">@lang('payment still on the books')</small>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td class="text-center text-muted py-4" colspan="10">@lang('No cheque has been recorded yet')</td></tr>
        @endforelse
    </tbody>
    @if (count($cheques))
        <tfoot>
            <tr class="table-active">
                <th></th>
                <th colspan="7" class="text-end">@lang('Total on this page')</th>
                <th class="text-end">{{ number_format((float) $cheques->sum('amount'), 2) }}</th>
                <th></th>
            </tr>
        </tfoot>
    @endif
</table>

{{ $cheques->links() }}
