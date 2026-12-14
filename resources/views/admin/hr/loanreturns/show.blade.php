@extends('admin.layouts.app', ['title' => 'Loan Return'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-file-earmark-text"></i></span><div><h5 class="erp-title">@lang('Employee Loan Return')</h5></div></div>

            <span class="badge bg-{{ statusButton($return->status) }}">{{ $return->status }}</span>

            <a href="{{ route('admin.loanreturn.edit', $return->id) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-pencil"></i> @lang('Edit')
            </a>
            <a href="{{ route('admin.loanreturn.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-list-ul"></i> @lang('Return List')
            </a>
        </div>

        <div class="card-body">
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><h6 class="mb-0">@lang('Employee')</h6></div>
                        <div class="card-body">
                            <div class="fw-semibold">{{ optional($return->employee)->name }}</div>
                            <div class="text-muted small">{{ optional($return->employee)->emp_id }}</div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="card h-100">
                        <div class="card-header"><h6 class="mb-0">@lang('Returned')</h6></div>
                        <div class="card-body d-flex align-items-center">
                            <div class="fs-3 fw-semibold text-success">
                                {{ gs('cur_sym') }}{{ number_format((float) $return->amount, 2) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <dl class="row mb-0">
                <dt class="col-6 col-md-2 text-muted">@lang('Invoice No')</dt>
                <dd class="col-6 col-md-4">{{ $return->invoice_no }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Date')</dt>
                <dd class="col-6 col-md-4">{{ $return->date }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Against Loan')</dt>
                <dd class="col-6 col-md-4">
                    {{ optional($return->loan)->invoice_no ?: '—' }}
                    <span class="text-muted small">
                        ({{ number_format((float) optional($return->loan)->total_amount, 2) }})
                    </span>
                </dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Payment Method')</dt>
                <dd class="col-6 col-md-4">{{ optional($return->paymentmethod)->name ?: '—' }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Account')</dt>
                <dd class="col-6 col-md-4">{{ optional($return->account)->title ?: '—' }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Entry User')</dt>
                <dd class="col-6 col-md-4">{{ optional($return->entryuser)->name ?: '—' }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Note')</dt>
                <dd class="col-6 col-md-10">{{ $return->note ?: '—' }}</dd>
            </dl>
        </div>
    </div>
    </div>
@endsection
