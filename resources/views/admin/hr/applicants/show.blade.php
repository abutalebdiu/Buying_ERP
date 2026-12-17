@extends('admin.layouts.app', ['title' => 'Applicant Details'])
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
                        <h5 class="erp-title">@lang('Applicant Details')</h5>
                        <div class="erp-sub">#{{ $applicant->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.applicant.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Applicants')</a>
                    @if (adminCan('admin.applicant.edit') && ! $applicant->record_locked)
                        <a href="{{ route('admin.applicant.edit', $applicant->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.applicant.destroy') && ! $applicant->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.applicant.destroy', $applicant->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Job Post')</dt>
                        <dd>{{ collect([optional($applicant->jobPost)->code, optional($applicant->jobPost)->title])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Applied On')</dt>
                        <dd>{{ optional($applicant->applied_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Name')</dt>
                        <dd>{{ $applicant->name }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Email')</dt>
                        <dd>{{ $applicant->email }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Mobile')</dt>
                        <dd>{{ $applicant->phone }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Came Through')</dt>
                        <dd>{{ ['website' => 'Company website', 'job_portal' => 'Job portal', 'referral' => 'Referral', 'walk_in' => 'Walk-in', 'agency' => 'Recruitment agency', 'social' => 'Social media', 'other' => 'Other'][$applicant->source ?? ''] ?? $applicant->source }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Current Company')</dt>
                        <dd>{{ $applicant->current_company }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Experience (years)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($applicant->experience_years, 1, 1) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Expected Salary (BDT/month)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($applicant->expected_salary, 2, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Stage')</dt>
                        <dd>{{ \App\Support\Hr::label(\App\Support\Hr::APPLICANT_STAGES, $applicant->stage) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Interview At')</dt>
                        <dd>{{ optional($applicant->interview_at)->format('d M Y h:i A') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Interview Score (%)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($applicant->interview_score, 4, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Salary Offered (BDT/month)')</dt>
                        <dd>{{ \App\Lib\ErpFormat::number($applicant->offered_salary, 2, 2) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Joining On')</dt>
                        <dd>{{ optional($applicant->joining_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Why Not Taken')</dt>
                        <dd>{{ $applicant->rejection_reason }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($applicant->remarks)) !!}</dd>
                    </div>
                    @isset($applicant->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($applicant->status) }}">{{ $applicant->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($applicant->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($applicant, 'entryuser')) @lang('by') {{ optional($applicant->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($applicant->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($applicant, 'edituser') && $applicant->edit_id) @lang('by') {{ optional($applicant->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.hr.partials.applicant-actions', ['item' => $applicant])
    </div>
@endsection
