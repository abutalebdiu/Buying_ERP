{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Event')</th>
            <th>@lang('Business Model')</th>
            <th>@lang('Money Path')</th>
            <th>@lang('Debit Ledger (blank: from the record)')</th>
            <th>@lang('Credit Ledger (blank: from the record)')</th>
            <th>@lang('Rule Is On')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($postingrules as $item)
            <tr>
                <td>{{ $postingrules->firstItem() + $loop->index }}</td>
                <td>{{ __(\App\Support\Finance::eventLabel($item->event)) }}</td>
                <td>{{ __(\App\Support\Finance::MODELS[$item->business_model ?? ''] ?? $item->business_model) }}</td>
                <td>{{ __(\App\Support\Finance::PATHS[$item->money_path ?? ''] ?? $item->money_path) }}</td>
                <td>{{ $item->debitLedger ? $item->debitLedger->code.' '.$item->debitLedger->name : __(\App\Support\Finance::FROM_LABELS[\App\Support\Finance::blankSide($item->event, 'debit')] ?? 'Not set') }}</td>
                <td>{{ $item->creditLedger ? $item->creditLedger->code.' '.$item->creditLedger->name : __(\App\Support\Finance::FROM_LABELS[\App\Support\Finance::blankSide($item->event, 'credit')] ?? 'Not set') }}</td>
                <td>{{ $item->is_active ? __('Yes') : __('No') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.postingrule.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.postingrule.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.postingrule.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.postingrule.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.postingrule.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Posting Rules found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $postingrules->links() }}</div>
