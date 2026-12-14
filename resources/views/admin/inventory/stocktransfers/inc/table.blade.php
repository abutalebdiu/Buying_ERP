{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Transfer No.')</th>
            <th>@lang('Transfer Date')</th>
            <th>@lang('From Warehouse')</th>
            <th>@lang('To Warehouse')</th>
            <th>@lang('Stage')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($stocktransfers as $item)
            <tr>
                <td>{{ $stocktransfers->firstItem() + $loop->index }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ optional($item->transfer_on)->format('d M Y') }}</td>
                <td>{{ collect([optional($item->fromWarehouse)->code, optional($item->fromWarehouse)->name])->filter()->implode(' - ') }}</td>
                <td>{{ collect([optional($item->toWarehouse)->code, optional($item->toWarehouse)->name])->filter()->implode(' - ') }}</td>
                <td>{{ $item->stage_label }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.stocktransfer.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.stocktransfer.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.stocktransfer.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.stocktransfer.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.stocktransfer.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Stock Transfers found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $stocktransfers->links() }}</div>
