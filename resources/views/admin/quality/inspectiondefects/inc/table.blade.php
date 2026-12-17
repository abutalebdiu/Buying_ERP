{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Defect')</th>
            <th>@lang('Severity')</th>
            <th class="text-end">@lang('Found')</th>
            <th>@lang('Remark')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($inspectiondefects as $item)
            <tr>
                <td>{{ $inspectiondefects->firstItem() + $loop->index }}</td>
                <td>{{ collect([optional($item->defectCode)->code, optional($item->defectCode)->name])->filter()->implode(' - ') }}</td>
                <td>{{ ['critical' => 'Critical', 'major' => 'Major', 'minor' => 'Minor'][$item->severity ?? ''] ?? $item->severity }}</td>
                <td class="text-end">{{ $item->qty }}</td>
                <td>{{ $item->remark }}</td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.inspectiondefect.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.inspectiondefect.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.inspectiondefect.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.inspectiondefect.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.inspectiondefect.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Inspection Defects found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $inspectiondefects->links() }}</div>
