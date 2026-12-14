@extends('admin.layouts.app', ['title' => 'Salary Increment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-file-earmark-text"></i></span><div><h5 class="erp-title">@lang('Salary Increment')</h5></div></div>

            <a href="{{ route('admin.salaryincrement.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-list-ul"></i> @lang('Increment History')
            </a>
        </div>

        <div class="card-body">
            <div class="row g-3 mb-3 align-items-center">
                <div class="col-12 col-md-5">
                    <div class="card h-100">
                        <div class="card-header"><h6 class="mb-0">@lang('Previous Salary')</h6></div>
                        <div class="card-body">
                            <div class="fs-4 text-muted">
                                {{ gs('cur_sym') }}{{ number_format((float) $increment->previous_amount, 2) }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-2 text-center">
                    <i class="bi bi-arrow-right fs-3 text-muted"></i>
                    <div class="fw-semibold text-success">
                        +{{ number_format((float) $increment->increment_amount, 2) }}
                    </div>
                    <div class="text-muted small">{{ number_format((float) $increment->increment_percent, 2) }}%</div>
                </div>

                <div class="col-12 col-md-5">
                    <div class="card h-100">
                        <div class="card-header"><h6 class="mb-0">@lang('New Salary')</h6></div>
                        <div class="card-body">
                            <div class="fs-4 fw-semibold">
                                {{ gs('cur_sym') }}{{ number_format((float) $increment->new_amount, 2) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <dl class="row mb-0">
                <dt class="col-6 col-md-2 text-muted">@lang('Employee')</dt>
                <dd class="col-6 col-md-4">
                    {{ optional($increment->employee)->name }}
                    <span class="text-muted small">({{ optional($increment->employee)->emp_id }})</span>
                </dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Department')</dt>
                <dd class="col-6 col-md-4">
                    {{ optional(optional($increment->employee)->department)->name ?: '—' }}
                </dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Decision Date')</dt>
                <dd class="col-6 col-md-4">{{ $increment->date }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Effective From')</dt>
                <dd class="col-6 col-md-4">
                    {{ optional($increment->month)->name }} {{ optional($increment->year)->name }}
                </dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Entry User')</dt>
                <dd class="col-6 col-md-4">{{ optional($increment->entryuser)->name ?: '—' }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Note')</dt>
                <dd class="col-6 col-md-10">{{ $increment->note ?: '—' }}</dd>
            </dl>
        </div>
    </div>
    </div>
@endsection
