{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Inspection No.')</th>
            <th>@lang('Inspected On')</th>
            <th>@lang('Order')</th>
            <th>@lang('Type')</th>
            <th>@lang('Factory')</th>
            <th class="text-end">@lang('Lot Qty (pcs)')</th>
            <th>@lang('Result')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($inspections as $item)
            <tr>
                <td>{{ $inspections->firstItem() + $loop->index }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ optional($item->inspected_on)->format('d M Y') }}</td>
                <td>{{ $item->order?->oid }}</td>
                <td>{{ $item->type_label }}</td>
                <td>{{ collect([optional($item->factory)->code, optional($item->factory)->company_name])->filter()->implode(' - ') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->lot_qty, 3, 2) }}</td>
                <td>{{ $item->result_label }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.inspection.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.inspection.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.inspection.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.inspection.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.inspection.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Inspections found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $inspections->links() }}</div>
