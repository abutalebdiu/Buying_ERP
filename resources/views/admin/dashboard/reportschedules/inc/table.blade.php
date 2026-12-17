{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Schedule Name')</th>
            <th>@lang('Report')</th>
            <th>@lang('How Often')</th>
            <th>@lang('Send At (24-hour, Dhaka time)')</th>
            <th>@lang('Send To (emails)')</th>
            <th>@lang('Last Sent')</th>
            <th>@lang('Last Result')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($reportschedules as $item)
            <tr>
                <td>{{ $reportschedules->firstItem() + $loop->index }}</td>
                <td>{{ $item->name }}</td>
                <td>{{ __(\App\Support\Board::MAIL_REPORTS[$item->report_code ?? ''][0] ?? $item->report_code) }}</td>
                <td>{{ __(\App\Support\Board::FREQUENCIES[$item->frequency ?? ''] ?? $item->frequency) }}</td>
                <td>{{ $item->send_at }}</td>
                <td>{{ \Illuminate\Support\Str::limit($item->recipients, 80) }}</td>
                <td>{{ optional($item->last_run_at)->format('d M Y h:i A') }}</td>
                <td>{{ $item->last_result ? __(ucfirst($item->last_result)) : __('Not sent yet') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.reportschedule.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.reportschedule.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.reportschedule.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                                @if (adminCan('admin.reportschedule.preview'))<li><a class="dropdown-item" href="{{ route('admin.reportschedule.preview', $item->id) }}" target="_blank" rel="noopener"><i class="bi bi-eye"></i> @lang('Preview Email')</a></li>@endif
                                @if (adminCan('admin.reportschedule.send'))<li><form method="POST" action="{{ route('admin.reportschedule.send', $item->id) }}">@csrf<button class="dropdown-item"><i class="bi bi-send"></i> @lang('Send Now')</button></form></li>@endif
                            @endif
                            @if (adminCan('admin.reportschedule.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.reportschedule.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Report Schedules found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $reportschedules->links() }}</div>
