{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Order')</th>
            <th>@lang('Name')</th>
            <th>@lang('Planned On')</th>
            <th>@lang('Done On')</th>
            <th>@lang('Responsible')</th>
            <th>@lang('Delay Reason')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($tatasks as $item)
            <tr>
                <td>{{ $tatasks->firstItem() + $loop->index }}</td>
                <td>{{ optional($item->order)->id }}</td>
                <td>{{ $item->name }}</td>
                <td>{{ optional($item->planned_on)->format('d M Y') }}</td>
                <td>{{ optional($item->actual_on)->format('d M Y') }}</td>
                <td>{{ collect([optional($item->responsible)->emp_id, optional($item->responsible)->name])->filter()->implode(' - ') }}</td>
                <td>{{ collect([optional($item->delayReason)->code, optional($item->delayReason)->name])->filter()->implode(' - ') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.tatask.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.tatask.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.tatask.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.tatask.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.tatask.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No T&A Tasks found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $tatasks->links() }}</div>
