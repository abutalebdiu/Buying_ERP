{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Asset')</th>
            <th>@lang('Type')</th>
            <th>@lang('Serviced On')</th>
            <th>@lang('Service Provider')</th>
            <th class="text-end">@lang('Cost (BDT)')</th>
            <th>@lang('Next Service Due')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($assetmaintenances as $item)
            <tr>
                <td>{{ $assetmaintenances->firstItem() + $loop->index }}</td>
                <td>{{ collect([optional($item->asset)->code, optional($item->asset)->title])->filter()->implode(' - ') }}</td>
                <td>{{ ['repair' => 'Repair', 'service' => 'Routine service', 'amc' => 'Maintenance contract (AMC)', 'inspection' => 'Inspection / check', 'parts' => 'Parts replaced'][$item->type ?? ''] ?? $item->type }}</td>
                <td>{{ optional($item->serviced_on)->format('d M Y') }}</td>
                <td>{{ collect([optional($item->vendor)->code, optional($item->vendor)->company_name])->filter()->implode(' - ') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->cost, 2, 2) }}</td>
                <td>{{ optional($item->next_due_on)->format('d M Y') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.assetmaintenance.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.assetmaintenance.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.assetmaintenance.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.assetmaintenance.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.assetmaintenance.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Asset Repairs and Services found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $assetmaintenances->links() }}</div>
