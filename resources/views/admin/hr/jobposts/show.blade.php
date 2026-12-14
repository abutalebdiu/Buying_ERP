@extends('admin.layouts.app', ['title' => 'Job Post Details'])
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
                        <h5 class="erp-title">@lang('Job Post Details')</h5>
                        <div class="erp-sub">#{{ $jobpost->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.jobpost.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Job Posts')</a>
                    @if (adminCan('admin.jobpost.edit') && ! $jobpost->record_locked)
                        <a href="{{ route('admin.jobpost.edit', $jobpost->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.jobpost.destroy') && ! $jobpost->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.jobpost.destroy', $jobpost->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Job Title')</dt>
                        <dd>{{ $jobpost->title }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Department')</dt>
                        <dd>{{ optional($jobpost->department)->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Designation')</dt>
                        <dd>{{ optional($jobpost->designation)->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Employment Type')</dt>
                        <dd>{{ \App\Support\Hr::label(\App\Support\Hr::EMPLOYMENT_TYPES, $jobpost->employment_type) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Work Place')</dt>
                        <dd>{{ $jobpost->location }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Vacancies')</dt>
                        <dd>{{ $jobpost->vacancies }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Opens On')</dt>
                        <dd>{{ optional($jobpost->opens_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Closes On')</dt>
                        <dd>{{ optional($jobpost->closes_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Salary From (BDT/month)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($jobpost->salary_from, 2, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Salary To (BDT/month)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($jobpost->salary_to, 2, 2) }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Job Description')</dt>
                        <dd>{!! nl2br(e($jobpost->description)) !!}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Stage')</dt>
                        <dd>{{ \App\Support\Hr::label(\App\Support\Hr::POST_STAGES, $jobpost->stage) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Why Closed')</dt>
                        <dd>{{ $jobpost->closed_reason }}</dd>
                    </div>
                    @isset($jobpost->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($jobpost->status) }}">{{ $jobpost->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($jobpost->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($jobpost, 'entryuser')) @lang('by') {{ optional($jobpost->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($jobpost->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($jobpost, 'edituser') && $jobpost->edit_id) @lang('by') {{ optional($jobpost->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.hr.partials.post-summary', ['item' => $jobpost])
    </div>
@endsection
