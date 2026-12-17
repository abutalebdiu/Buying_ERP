{{-- The table alone, so the ajax endpoint can return just this. --}}
@php use App\Support\Backup; @endphp
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Started')</th>
            <th>@lang('Type')</th>
            <th>@lang('File')</th>
            <th class="text-end">@lang('Size (MB)')</th>
            <th>@lang('Result')</th>
            <th>@lang('Copy Elsewhere')</th>
            <th>@lang('Run By')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($backuplogs as $item)
            @php $onServer = Backup::path((object) $item->getAttributes()); @endphp
            <tr>
                <td>{{ $backuplogs->firstItem() + $loop->index }}</td>
                <td>{{ optional($item->started_at)->format('d M Y h:i A') }}</td>
                <td class="text-nowrap">{{ __(Backup::TYPES[$item->backup_type ?? ''] ?? $item->backup_type) }}</td>
                <td class="small">{{ $item->file ?: '—' }} @if ($item->file && ! $onServer)<span class="badge bg-light text-muted border">@lang('removed')</span>@endif</td>
                <td class="text-end">{{ $item->size_mb === null ? '—' : number_format((float) $item->size_mb, 3) }}</td>
                <td><span class="badge bg-{{ ['ok' => 'success', 'failed' => 'danger', 'running' => 'warning'][$item->stage ?? ''] ?? 'secondary' }}">{{ __(Backup::STAGES[$item->stage ?? ''] ?? $item->stage) }}</span>
                    @if ($item->error)<div class="small text-danger">{{ \Illuminate\Support\Str::limit($item->error, 80) }}</div>@endif</td>
                <td>
                    @if ($item->stage !== 'ok')
                        <span class="text-muted">—</span>
                    @elseif ($item->offsite_ok)
                        <span class="badge bg-success"><i class="bi bi-cloud-check"></i> {{ strtoupper($item->offsite_target) }}</span>
                    @elseif ($item->offsite_at)
                        <span class="badge bg-danger">@lang('Not sent')</span>
                        @if ($item->offsite_error)<div class="small text-danger">{{ \Illuminate\Support\Str::limit($item->offsite_error, 70) }}</div>@endif
                    @else
                        <span class="badge bg-light text-muted border">@lang('Only here')</span>
                    @endif
                </td>
                <td>{{ optional($item->runBy)->name ?? ($item->backup_type === 'scheduled' ? __('Nightly job') : '—') }}</td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.backup.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if ($onServer && $item->stage === 'ok' && adminCan('admin.backup.download'))
                                <li><a class="dropdown-item" href="{{ route('admin.backup.download', $item->id) }}"><i class="bi bi-download"></i> @lang('Download')</a></li>
                            @endif
                            @if ($onServer && $item->stage === 'ok' && adminCan('admin.backup.check'))
                                <li><form method="POST" action="{{ route('admin.backup.check', $item->id) }}">@csrf<button class="dropdown-item"><i class="bi bi-patch-check"></i> @lang('Check File')</button></form></li>
                            @endif
                            @if ($onServer && $item->stage === 'ok' && ! $item->offsite_ok && \App\Support\OffsiteBackup::target() !== 'off' && adminCan('admin.backup.sendagain'))
                                <li><form method="POST" action="{{ route('admin.backup.sendagain', $item->id) }}">@csrf<button class="dropdown-item"><i class="bi bi-cloud-arrow-up"></i> @lang('Send Copy')</button></form></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No backups yet')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $backuplogs->links() }}</div>
