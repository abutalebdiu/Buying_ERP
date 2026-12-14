{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Reconciliation')</th>
            <th>@lang('Date')</th>
            <th>@lang('Narration')</th>
            <th class="text-end">@lang('Money Out')</th>
            <th class="text-end">@lang('Money In')</th>
            <th>@lang('Matched Ledger Line')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($bankstatementlines as $item)
            <tr>
                <td>{{ $bankstatementlines->firstItem() + $loop->index }}</td>
                <td>{{ optional($item->bankReconciliation)->id }}</td>
                <td>{{ optional($item->line_on)->format('d M Y') }}</td>
                <td>{{ $item->description }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->debit, 2, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->credit, 2, 2) }}</td>
                <td>{{ $item->journalLine ? ($item->journalLine->journalEntry?->entry_no.' · '.\Carbon\Carbon::parse($item->journalLine->journalEntry?->date)->format('d M Y')) : __('Not matched') }}</td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.bankstatementline.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.bankstatementline.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.bankstatementline.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.bankstatementline.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.bankstatementline.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Bank Statement Lines found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $bankstatementlines->links() }}</div>
