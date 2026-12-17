{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Style')</th>
            <th>@lang('Product')</th>
            <th>@lang('Submitted On')</th>
            <th>@lang('Result')</th>
            <th>@lang('Result On')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($trimsapprovals as $item)
            <tr>
                <td>{{ $trimsapprovals->firstItem() + $loop->index }}</td>
                <td>{{ optional($item->style)->style_no }}</td>
                <td>{{ collect([optional($item->product)->code, optional($item->product)->name])->filter()->implode(' - ') }}</td>
                <td>{{ optional($item->submitted_on)->format('d M Y') }}</td>
                <td>{{ ['pending' => 'Pending', 'approved' => 'Approved', 'approved_with_comments' => 'Approved with comments', 'resubmit' => 'Resubmit', 'rejected' => 'Rejected'][$item->result ?? ''] ?? $item->result }}</td>
                <td>{{ optional($item->result_on)->format('d M Y') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.trimsapproval.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.trimsapproval.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.trimsapproval.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.trimsapproval.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.trimsapproval.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Trims Approvals found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $trimsapprovals->links() }}</div>
