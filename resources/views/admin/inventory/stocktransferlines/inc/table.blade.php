{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Product')</th>
            <th>@lang('Lot')</th>
            <th>@lang('From Bin')</th>
            <th>@lang('To Bin')</th>
            <th class="text-end">@lang('Qty')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($stocktransferlines as $item)
            <tr>
                <td>{{ $stocktransferlines->firstItem() + $loop->index }}</td>
                <td>{{ collect([optional($item->product)->code, optional($item->product)->name])->filter()->implode(' - ') }}</td>
                <td>{{ $item->lot?->code }}</td>
                <td>{{ $item->bin?->code }}</td>
                <td>{{ $item->toBin?->code }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->qty, 3, 2) }}</td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.stocktransferline.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.stocktransferline.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.stocktransferline.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.stocktransferline.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.stocktransferline.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Stock Transfer Lines found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $stocktransferlines->links() }}</div>
