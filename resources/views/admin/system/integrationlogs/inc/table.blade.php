{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Service')</th>
            <th>@lang('Direction')</th>
            <th>@lang('What / To')</th>
            <th class="text-end">@lang('Result Code')</th>
            <th>@lang('Error')</th>
            <th>@lang('When')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($integrationlogs as $item)
            <tr>
                <td>{{ $integrationlogs->firstItem() + $loop->index }}</td>
                <td>{{ $item->service }}</td>
                <td>{{ $item->direction === 'in' ? __('Coming in') : __('Going out') }}</td>
                <td>{{ $item->endpoint }}</td>
                <td class="text-end">{{ $item->http_status }}</td>
                <td class="{{ $item->error ? 'text-danger' : '' }}">{{ $item->error ? \Illuminate\Support\Str::limit($item->error, 80) : __('OK') }}</td>
                <td class="text-nowrap">{{ optional($item->created_at)->format('d M Y h:i A') }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.integrationlog.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Integration Logs found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $integrationlogs->links() }}</div>
