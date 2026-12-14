{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Product')</th>
            <th>@lang('Lot')</th>
            <th>@lang('Bin')</th>
            <th class="text-end">@lang('System Qty')</th>
            <th>@lang('Counted Qty')</th>
            <th class="text-end">@lang('Difference')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($stocktakelines as $item)
            <tr>
                <td>{{ $stocktakelines->firstItem() + $loop->index }}</td>
                <td>{{ collect([optional($item->product)->code, optional($item->product)->name])->filter()->implode(' - ') }}</td>
                <td>{{ $item->lot?->code }}</td>
                <td>{{ $item->bin?->code }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->system_qty, 3, 2) }}</td>
                <td>{{ ($item->counted_qty === null ? __('Not counted') : \App\Support\Inventory::qty($item->counted_qty)) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->difference, 3, 2) }}</td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.stocktakeline.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.stocktakeline.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.stocktakeline.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.stocktakeline.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.stocktakeline.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Stock Count Lines found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $stocktakelines->links() }}</div>
