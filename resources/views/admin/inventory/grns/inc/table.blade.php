{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('GRN No.')</th>
            <th>@lang('Received On')</th>
            <th>@lang('Warehouse')</th>
            <th>@lang('Supplier')</th>
            <th>@lang('Purchase')</th>
            <th>@lang('Supplier Challan No.')</th>
            <th>@lang('Stage')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($grns as $item)
            <tr>
                <td>{{ $grns->firstItem() + $loop->index }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ optional($item->received_on)->format('d M Y') }}</td>
                <td>{{ collect([optional($item->warehouse)->code, optional($item->warehouse)->name])->filter()->implode(' - ') }}</td>
                <td>{{ collect([optional($item->supplier)->code, optional($item->supplier)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ $item->purchase?->pid }}</td>
                <td>{{ $item->challan_no }}</td>
                <td>{{ $item->stage_label }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.grn.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.grn.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.grn.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.grn.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.grn.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No GRNs found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $grns->links() }}</div>
