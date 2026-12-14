{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Order Line')</th>
            <th>@lang('Color')</th>
            <th>@lang('Size')</th>
            <th class="text-end">@lang('Qty')</th>
            <th class="text-end">@lang('Price')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($ordersizebreakdowns as $item)
            <tr>
                <td>{{ $ordersizebreakdowns->firstItem() + $loop->index }}</td>
                <td>{{ optional($item->orderDetail)->id }}</td>
                <td>{{ collect([optional($item->color)->code, optional($item->color)->name])->filter()->implode(' - ') }}</td>
                <td>{{ collect([optional($item->size)->code, optional($item->size)->name])->filter()->implode(' - ') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->qty, 3, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->price, 4, 2) }}</td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.ordersizebreakdown.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.ordersizebreakdown.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.ordersizebreakdown.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.ordersizebreakdown.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.ordersizebreakdown.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Order Size Breakdowns found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $ordersizebreakdowns->links() }}</div>
