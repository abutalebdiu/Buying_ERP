{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Product')</th>
            <th>@lang('Color')</th>
            <th>@lang('Placement')</th>
            <th class="text-end">@lang('Consumption')</th>
            <th>@lang('UOM')</th>
            <th class="text-end">@lang('Wastage %')</th>
            <th>@lang('Supplier')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($bomitems as $item)
            <tr>
                <td>{{ $bomitems->firstItem() + $loop->index }}</td>
                <td>{{ collect([optional($item->product)->code, optional($item->product)->name])->filter()->implode(' - ') }}</td>
                <td>{{ collect([optional($item->color)->code, optional($item->color)->name])->filter()->implode(' - ') }}</td>
                <td>{{ $item->placement }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->consumption, 3, 2) }}</td>
                <td>{{ collect([optional($item->uom)->code, optional($item->uom)->name])->filter()->implode(' - ') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->wastage_pct, 4, 2) }}</td>
                <td>{{ collect([optional($item->supplier)->code, optional($item->supplier)->company_name])->filter()->implode(' - ') }}</td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.bomitem.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.bomitem.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.bomitem.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.bomitem.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.bomitem.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No BOM Items found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $bomitems->links() }}</div>
