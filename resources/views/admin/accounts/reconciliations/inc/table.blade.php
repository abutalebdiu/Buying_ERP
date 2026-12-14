{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped align-middle">
    <thead>
        <tr>
            <th class="text-end">@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Account')</th>
            <th>@lang('Statement date')</th>
            <th class="text-end">@lang('Statement says')</th>
            <th class="text-end">@lang('Books said')</th>
            <th class="text-end">@lang('Not presented')</th>
            <th>@lang('Status')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($reconciliations as $item)
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a href="{{ route('admin.reconciliation.show', $item->id) }}" class="dropdown-item"><i class="bi bi-list-check"></i> {{ $item->isClosed() ? __('View') : __('Continue') }}</a>
                            </li>
                            @if (!$item->isClosed())
                                <li>
                                    <button type="button" class="dropdown-item text-danger confirmationBtn"
                                        data-question="@lang('Delete this reconciliation? Its ticks are released.')"
                                        data-action="{{ route('admin.reconciliation.destroy', $item->id) }}"><i class="bi bi-trash"></i> @lang('Remove')</button>
                                </li>
                            @endif
                        </ul>
                    </div>
                </td>
                <td>{{ $reconciliations->firstItem() + $loop->index }}</td>
                <td>{{ $item->account?->title ?: '—' }}</td>
                <td class="text-nowrap">{{ $item->statement_date?->format('d M Y') }}</td>
                <td class="text-end">{{ number_format((float) $item->statement_balance, 2) }}</td>
                <td class="text-end">
                    {{ $item->books_balance === null ? '—' : number_format((float) $item->books_balance, 2) }}
                </td>
                <td class="text-end">
                    {{ $item->unpresented === null ? '—' : number_format((float) $item->unpresented, 2) }}
                </td>
                <td>
                    @if ($item->isClosed())
                        <span class="badge bg-success">@lang('Agreed')</span>
                        <small class="text-muted d-block">
                            {{ $item->closed_at?->format('d M Y') }}{{ $item->closedby ? ' — ' . $item->closedby->name : '' }}
                        </small>
                    @else
                        <span class="badge bg-warning text-dark">@lang('Open')</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td class="text-center text-muted py-4" colspan="8">@lang('No statement has been reconciled yet')</td></tr>
        @endforelse
    </tbody>
</table>

{{ $reconciliations->links() }}
