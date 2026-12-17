{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Name')</th>
            <th>@lang('Inspection Level')</th>
            <th>@lang('Critical AQL')</th>
            <th>@lang('Major AQL')</th>
            <th>@lang('Minor AQL')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($aqlplans as $item)
            <tr>
                <td>{{ $aqlplans->firstItem() + $loop->index }}</td>
                <td>{{ $item->name }}</td>
                <td>{{ ['I' => 'General I', 'II' => 'General II', 'III' => 'General III', 'S-1' => 'Special S-1', 'S-2' => 'Special S-2', 'S-3' => 'Special S-3', 'S-4' => 'Special S-4'][$item->inspection_level ?? ''] ?? $item->inspection_level }}</td>
                <td>{{ \App\Support\Qc::aqlLabel($item->aql_critical) }}</td>
                <td>{{ \App\Support\Qc::aqlLabel($item->aql_major) }}</td>
                <td>{{ \App\Support\Qc::aqlLabel($item->aql_minor) }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.aqlplan.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.aqlplan.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.aqlplan.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.aqlplan.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.aqlplan.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No AQL Plans found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $aqlplans->links() }}</div>
