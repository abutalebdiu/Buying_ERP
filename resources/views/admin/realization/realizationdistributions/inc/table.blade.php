{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Export Money')</th>
            <th>@lang('Goes To')</th>
            <th>@lang('Settles')</th>
            <th class="text-end">@lang('Amount')</th>
            <th class="text-end">@lang('In BDT')</th>
            <th>@lang('Bank Account')</th>
            <th>@lang('Remarks')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($realizationdistributions as $item)
            <tr>
                <td>{{ $realizationdistributions->firstItem() + $loop->index }}</td>
                <td>{{ $item->realization?->code }}</td>
                <td>{{ __(\App\Support\Income::DIST_HEADS[$item->head ?? ''] ?? (string) $item->head) }}</td>
                <td>{{ $item->reference_label }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->amount, 4, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->base_amount, 2, 2) }}</td>
                <td>{{ optional($item->account)->title }}</td>
                <td>{{ $item->remarks }}</td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.realizationdistribution.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.realizationdistribution.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.realizationdistribution.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.realizationdistribution.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.realizationdistribution.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Money Shared Out found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $realizationdistributions->links() }}</div>
