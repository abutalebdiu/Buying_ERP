{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th class="text-end">@lang('Carton From')</th>
            <th class="text-end">@lang('Carton To')</th>
            <th>@lang('Order Line')</th>
            <th>@lang('Colour')</th>
            <th>@lang('Size Ratio')</th>
            <th class="text-end">@lang('Pcs / Carton')</th>
            <th class="text-end">@lang('Net kg / Carton')</th>
            <th class="text-end">@lang('Gross kg / Carton')</th>
            <th>@lang('Carton Size (L x W x H cm)')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($cartons as $item)
            <tr>
                <td>{{ $cartons->firstItem() + $loop->index }}</td>
                <td class="text-end">{{ $item->carton_from }}</td>
                <td class="text-end">{{ $item->carton_to }}</td>
                <td>{{ \App\Support\Sourcing::lineLabel($item->order_detail_id, false) }}</td>
                <td>{{ collect([optional($item->color)->code, optional($item->color)->name])->filter()->implode(' - ') }}</td>
                <td>{{ $item->size_ratio_label }}</td>
                <td class="text-end">{{ $item->pcs_per_carton }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->net_kg, 3, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->gross_kg, 3, 2) }}</td>
                <td>{{ $item->dims }}</td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.carton.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.carton.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.carton.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.carton.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.carton.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Cartons found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $cartons->links() }}</div>
