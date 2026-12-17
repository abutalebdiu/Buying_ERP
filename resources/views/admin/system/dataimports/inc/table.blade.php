{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('What')</th>
            <th>@lang('File')</th>
            <th class="text-end">@lang('Rows')</th>
            <th class="text-end">@lang('Rows Imported')</th>
            <th>@lang('Stage')</th>
            <th>@lang('Imported By')</th>
            <th>@lang('Uploaded By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($dataimports as $item)
            <tr>
                <td>{{ $dataimports->firstItem() + $loop->index }}</td>
                <td>{{ __(\App\Support\Import::TYPES[$item->type ?? ''][0] ?? $item->type) }}</td>
                <td>{{ $item->original_name }}</td>
                <td class="text-end">{{ $item->rows_total }}</td>
                <td class="text-end">{{ $item->rows_ok }}</td>
                <td><span class="badge bg-{{ ['imported' => 'success', 'checked' => 'info', 'has_errors' => 'danger'][$item->stage ?? ''] ?? 'secondary' }}">{{ __(\App\Support\Import::STAGES[$item->stage ?? ''] ?? $item->stage) }}</span></td>
                <td>{{ optional($item->importedBy)->name }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.dataimport.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.dataimport.destroy') && $item->stage !== 'imported')
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.dataimport.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Data Imports found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $dataimports->links() }}</div>
