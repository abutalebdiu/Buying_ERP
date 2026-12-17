{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Note No.')</th>
            <th>@lang('Note')</th>
            <th>@lang('To Party')</th>
            <th>@lang('Issue Date')</th>
            <th class="text-end">@lang('Amount')</th>
            <th>@lang('Against')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($creditdebitnotes as $item)
            <tr>
                <td>{{ $creditdebitnotes->firstItem() + $loop->index }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ __(\App\Support\Income::NOTE_TYPES[$item->note_type ?? ''] ?? (string) $item->note_type) }}</td>
                <td>{{ collect([optional($item->party)->code, optional($item->party)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ optional($item->issued_on)->format('d M Y') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->amount, 4, 2) }}</td>
                <td>{{ $item->reference_label }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.creditdebitnote.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.creditdebitnote.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.creditdebitnote.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.creditdebitnote.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.creditdebitnote.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Credit & Debit Notes found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $creditdebitnotes->links() }}</div>
