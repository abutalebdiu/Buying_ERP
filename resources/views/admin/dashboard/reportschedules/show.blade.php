@extends('admin.layouts.app', ['title' => 'Report Schedule Details'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-card-text"></i></span>
                    <div>
                        <h5 class="erp-title">@lang('Report Schedule Details')</h5>
                        <div class="erp-sub">#{{ $reportschedule->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.reportschedule.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Report Schedules')</a>
                    @if (adminCan('admin.reportschedule.edit') && ! $reportschedule->record_locked)
                        <a href="{{ route('admin.reportschedule.edit', $reportschedule->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.reportschedule.destroy') && ! $reportschedule->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.reportschedule.destroy', $reportschedule->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Schedule Name')</dt>
                        <dd>{{ $reportschedule->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Report')</dt>
                        <dd>{{ __(\App\Support\Board::MAIL_REPORTS[$reportschedule->report_code ?? ''][0] ?? $reportschedule->report_code) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('How Often')</dt>
                        <dd>{{ __(\App\Support\Board::FREQUENCIES[$reportschedule->frequency ?? ''] ?? $reportschedule->frequency) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Send At (24-hour, Dhaka time)')</dt>
                        <dd>{{ $reportschedule->send_at }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Day of the Week (weekly)')</dt>
                        <dd>{{ $reportschedule->weekday ? __(\App\Support\Board::WEEKDAYS[$reportschedule->weekday ?? ''] ?? '') : '' }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Day of the Month (monthly)')</dt>
                        <dd>{{ $reportschedule->month_day }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Send To (emails)')</dt>
                        <dd>{!! nl2br(e($reportschedule->recipients)) !!}</dd>
                    </div>
                    @isset($reportschedule->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($reportschedule->status) }}">{{ $reportschedule->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($reportschedule->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($reportschedule, 'entryuser')) @lang('by') {{ optional($reportschedule->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($reportschedule->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($reportschedule, 'edituser') && $reportschedule->edit_id) @lang('by') {{ optional($reportschedule->edituser)->name }} @endif</span>
            </div>
        </div>

    </div>
@endsection
