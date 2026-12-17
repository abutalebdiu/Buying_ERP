{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Party Type')</th>
            <th>@lang('Party')</th>
            <th>@lang('Type')</th>
            <th>@lang('Subject')</th>
            <th>@lang('Body')</th>
            <th>@lang('Happened At')</th>
            <th>@lang('Next Action On')</th>
            <th>@lang('Owner')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($communications as $item)
            <tr>
                <td>{{ $communications->firstItem() + $loop->index }}</td>
                <td>{{ ['App\\Models\\User' => 'Party'][$item->related_type ?? ''] ?? $item->related_type }}</td>
                <td>{{ collect([optional($item->related)->code, optional($item->related)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ ['call' => 'Phone call', 'meeting' => 'Meeting', 'email' => 'Email', 'visit' => 'Visit', 'video' => 'Video call', 'message' => 'Message'][$item->type ?? ''] ?? $item->type }}</td>
                <td>{{ $item->subject }}</td>
                <td>{{ \Illuminate\Support\Str::limit($item->body, 80) }}</td>
                <td>{{ optional($item->happened_at)->format('d M Y h:i A') }}</td>
                <td>{{ optional($item->next_action_on)->format('d M Y') }}</td>
                <td>{{ optional($item->owner)->name }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.communication.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.communication.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.communication.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.communication.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.communication.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Communications found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $communications->links() }}</div>
