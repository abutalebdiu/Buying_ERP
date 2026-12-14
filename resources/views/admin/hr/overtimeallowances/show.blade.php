@extends('admin.layouts.app', ['title' => 'Over Time Allowance'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-file-earmark-text"></i></span><div><h5 class="erp-title">@lang('Over Time Allowance')</h5></div></div>

            @if ($overtime->account_id)
                <span class="badge bg-success">@lang('Paid from account')</span>
            @else
                <span class="badge bg-warning text-dark">@lang('Paid with salary')</span>
            @endif

            <a href="{{ route('admin.overtimeallowance.edit', $overtime->id) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-pencil"></i> @lang('Edit')
            </a>
            <a href="{{ route('admin.overtimeallowance.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-list-ul"></i> @lang('Overtime List')
            </a>
        </div>

        <div class="card-body">
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><h6 class="mb-0">@lang('Employee')</h6></div>
                        <div class="card-body">
                            <div class="fw-semibold">{{ optional($overtime->employee)->name }}</div>
                            <div class="text-muted small">{{ optional($overtime->employee)->emp_id }}</div>
                            <div class="text-muted small">
                                {{ optional(optional($overtime->employee)->department)->name ?: '—' }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><h6 class="mb-0">@lang('Amount')</h6></div>
                        <div class="card-body d-flex align-items-center">
                            <div class="fs-3 fw-semibold">
                                {{ gs('cur_sym') }}{{ number_format((float) $overtime->amount, 2) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <dl class="row mb-0">
                <dt class="col-6 col-md-2 text-muted">@lang('Invoice No')</dt>
                <dd class="col-6 col-md-4">{{ $overtime->invoice_no ?: '—' }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Date')</dt>
                <dd class="col-6 col-md-4">{{ $overtime->date }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Payment Method')</dt>
                <dd class="col-6 col-md-4">{{ optional($overtime->paymentmethod)->name ?: '—' }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Account')</dt>
                <dd class="col-6 col-md-4">{{ optional($overtime->account)->title ?: __('Not paid yet — with salary') }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Entry User')</dt>
                <dd class="col-6 col-md-4">{{ optional($overtime->entryuser)->name ?: '—' }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Last Edited')</dt>
                <dd class="col-6 col-md-4">{{ $overtime->edit_at ?: '—' }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Note')</dt>
                <dd class="col-6 col-md-10">{{ $overtime->note ?: '—' }}</dd>
            </dl>
        </div>
    </div>
    </div>
@endsection
