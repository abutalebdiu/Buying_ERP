@extends('admin.layouts.app', ['title' => 'Arrear Salary'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-file-earmark-text"></i></span><div><h5 class="erp-title">@lang('Arrear Salary')</h5></div></div>

            <span class="badge bg-{{ statusButton($arrear->status) }}">{{ $arrear->status }}</span>

            <a href="{{ route('admin.arrearsalary.edit', $arrear->id) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-pencil"></i> @lang('Edit')
            </a>
            <a href="{{ route('admin.arrearsalary.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-list-ul"></i> @lang('Arrear List')
            </a>
        </div>

        <div class="card-body">
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><h6 class="mb-0">@lang('Employee')</h6></div>
                        <div class="card-body">
                            <div class="fw-semibold">{{ optional($arrear->employee)->name }}</div>
                            <div class="text-muted small">
                                {{ optional($arrear->employee)->emp_id }}
                                @if (optional($arrear->employee)->designation)
                                    · {{ $arrear->employee->designation }}
                                @endif
                            </div>
                            <div class="text-muted small">
                                {{ optional(optional($arrear->employee)->department)->name ?: '—' }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><h6 class="mb-0">@lang('Amount')</h6></div>
                        <div class="card-body d-flex align-items-center">
                            <div class="fs-3 fw-semibold">
                                {{ gs('cur_sym') }}{{ number_format((float) $arrear->amount, 2) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <dl class="row mb-0">
                <dt class="col-6 col-md-2 text-muted">@lang('Pay In')</dt>
                <dd class="col-6 col-md-4">
                    {{ optional($arrear->month)->name }} {{ optional($arrear->year)->name }}
                </dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Arrear For')</dt>
                <dd class="col-6 col-md-4">
                    {{ optional($arrear->arrearmonth)->name ?: '—' }} {{ optional($arrear->arrearyear)->name }}
                </dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Entry User')</dt>
                <dd class="col-6 col-md-4">{{ optional($arrear->entryuser)->name ?: '—' }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Last Edited')</dt>
                <dd class="col-6 col-md-4">{{ $arrear->edit_at ?: '—' }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Note')</dt>
                <dd class="col-6 col-md-10">{{ $arrear->note ?: '—' }}</dd>
            </dl>
        </div>
    </div>
    </div>
@endsection
