{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Documents')</th>
            <th>@lang('Discrepancy')</th>
            <th>@lang('Found by System')</th>
            <th>@lang('Details')</th>
            <th class="text-end">@lang('Discrepancy Fee')</th>
            <th>@lang('Settled On')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($discrepancies as $item)
            <tr>
                <td>{{ $discrepancies->firstItem() + $loop->index }}</td>
                <td>{{ $item->lcDocumentSubmission?->code }}</td>
                <td>{{ __(\App\Support\Lc::DISCREPANCY_KINDS[$item->kind ?? ''] ?? (string) $item->kind) }}</td>
                <td>{{ $item->is_auto ? __('Yes') : __('No') }}</td>
                <td>{{ \Illuminate\Support\Str::limit($item->description, 80) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->fee, 4, 2) }}</td>
                <td>{{ optional($item->resolved_on)->format('d M Y') }}</td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.discrepancy.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.discrepancy.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.discrepancy.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.discrepancy.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.discrepancy.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Discrepancies found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $discrepancies->links() }}</div>
