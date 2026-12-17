{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('View Name')</th>
            <th>@lang('Page')</th>
            <th>@lang('Saved By')</th>
            <th>@lang('Shared with Everyone')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($savedreports as $item)
            <tr>
                <td>{{ $savedreports->firstItem() + $loop->index }}</td>
                <td>@if (adminCan('admin.savedview.open'))<a href="{{ route('admin.savedview.open', $item->id) }}">{{ $item->name }}</a>@else{{ $item->name }}@endif</td>
                <td>{{ __(\App\Support\Board::VIEWS[$item->report_code ?? ''] ?? $item->report_code) }}</td>
                <td>{{ optional($item->admin)->name }}</td>
                <td>{{ $item->is_shared ? __('Yes') : __('Only me') }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            @php $mine = (int) $item->admin_id === (int) auth('admin')->id() || (int) auth('admin')->id() === 1; @endphp
                            @if (adminCan('admin.savedview.open'))
                                <li><a class="dropdown-item" href="{{ route('admin.savedview.open', $item->id) }}"><i class="bi bi-box-arrow-up-right"></i> @lang('Open')</a></li>
                            @endif
                            <li><a class="dropdown-item" href="{{ route('admin.savedview.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if ($mine && adminCan('admin.savedview.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.savedview.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if ($mine && adminCan('admin.savedview.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.savedview.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No saved views yet. Use Save This View on a report page.')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $savedreports->links() }}</div>
