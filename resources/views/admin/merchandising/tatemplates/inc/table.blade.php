{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Name')</th>
            <th>@lang('Business Model')</th>
            <th class="text-end">@lang('Lead Time (days)')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($tatemplates as $item)
            <tr>
                <td>{{ $tatemplates->firstItem() + $loop->index }}</td>
                <td>{{ $item->name }}</td>
                <td>{{ ['agency' => 'Buying house commission', 'direct' => 'Direct export', 'both' => 'Both'][$item->business_model ?? ''] ?? $item->business_model }}</td>
                <td class="text-end">{{ $item->lead_days }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.tatemplate.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.tatemplate.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.tatemplate.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.tatemplate.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.tatemplate.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No T&A Templates found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $tatemplates->links() }}</div>
