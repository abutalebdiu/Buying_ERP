@extends('admin.layouts.app', ['title' => 'Backup'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php use App\Support\Backup; $b = $backuplog; @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-database"></i></span>
                    <div>
                        <h5 class="erp-title">@lang('Backup') #{{ $b->id }}</h5>
                        <div class="erp-sub"><span class="badge bg-{{ ['ok' => 'success', 'failed' => 'danger', 'running' => 'warning'][$b->stage ?? ''] ?? 'secondary' }}">{{ __(Backup::STAGES[$b->stage ?? ''] ?? $b->stage) }}</span></div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.backup.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Backups')</a>
                    @if ($onServer && $b->stage === 'ok' && adminCan('admin.backup.download'))
                        <a href="{{ route('admin.backup.download', $b->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-download"></i> @lang('Download')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4"><dt>@lang('Type')</dt><dd>{{ __(Backup::TYPES[$b->backup_type ?? ''] ?? $b->backup_type) }}</dd></div>
                    <div class="col-12 col-md-4"><dt>@lang('Started')</dt><dd>{{ optional($b->started_at)->format('d M Y h:i:s A') }}</dd></div>
                    <div class="col-12 col-md-4"><dt>@lang('Finished')</dt><dd>{{ optional($b->finished_at)->format('d M Y h:i:s A') ?? '—' }}</dd></div>
                    <div class="col-12 col-md-4"><dt>@lang('File')</dt><dd>{{ $b->file ?: '—' }} @if ($b->file && ! $onServer)<span class="badge bg-light text-muted border">@lang('removed from the server')</span>@endif</dd></div>
                    <div class="col-12 col-md-4"><dt>@lang('Size (MB)')</dt><dd>{{ $b->size_mb === null ? '—' : number_format((float) $b->size_mb, 3) }}</dd></div>
                    <div class="col-12 col-md-4"><dt>@lang('Run By')</dt><dd>{{ optional($b->runBy)->name ?? ($b->backup_type === 'scheduled' ? __('Nightly job') : '—') }}</dd></div>
                    <div class="col-12 col-md-4"><dt>@lang('Copy Elsewhere')</dt><dd>
                        @if ($b->offsite_ok)<span class="badge bg-success">{{ strtoupper($b->offsite_target) }}</span> {{ optional($b->offsite_at)->format('d M Y h:i A') }}
                        @elseif ($b->offsite_at)<span class="badge bg-danger">@lang('Not sent')</span> <span class="small text-danger">{{ $b->offsite_error }}</span>
                        @else @lang('Only on this server') @endif</dd></div>
                    <div class="col-12 col-md-4"><dt>@lang('Last Checked')</dt><dd>{{ optional($b->checked_at)->format('d M Y h:i A') ?? __('When made') }}</dd></div>
                    <div class="col-12"><dt>@lang('SHA-256 Checksum')</dt><dd class="small text-break"><code>{{ $b->checksum ?: '—' }}</code></dd></div>
                    @if ($b->error)<div class="col-12"><dt>@lang('Problem')</dt><dd class="text-danger">{{ $b->error }}</dd></div>@endif
                </dl>
            </div>
        </div>
    </div>
@endsection
