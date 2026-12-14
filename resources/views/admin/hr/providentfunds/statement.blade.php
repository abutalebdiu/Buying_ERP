@extends('admin.layouts.app', ['title' => 'Provident Fund Statement'])

@section('panel')
    @include('admin.orders.documents.errors')

    <div class="card">
        <div class="card-header d-flex flex-wrap gap-2 align-items-center">
            <h6 class="mb-0 me-auto">
                @lang('Statement') — {{ $employee->name }}
                <span class="text-muted small">({{ $employee->emp_id }})</span>
            </h6>

            @if ($balance > 0 && adminCan('admin.providentfund.withdrawal'))
                <a href="{{ route('admin.providentfund.withdrawal', ['employee_id' => $employee->id]) }}"
                   class="btn btn-primary btn-sm">
                    <i class="bi bi-cash-coin"></i> @lang('Withdraw')
                </a>
            @endif

            <a href="{{ route('admin.providentfund.members') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-people"></i> @lang('Members')
            </a>
        </div>

        <div class="card-body">
            <dl class="row mb-3">
                <dt class="col-6 col-md-2 text-muted">@lang('Department')</dt>
                <dd class="col-6 col-md-4">{{ optional($employee->department)->name ?: '—' }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Join Date')</dt>
                <dd class="col-6 col-md-4">{{ $employee->joindate ?: '—' }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Membership')</dt>
                <dd class="col-6 col-md-4">
                    @if ($employee->status !== 'Active')
                        <span class="badge bg-dark">@lang('Left / Inactive')</span>
                    @elseif ($employee->pf_allow !== 'Yes')
                        <span class="badge bg-secondary">@lang('Not enrolled')</span>
                    @elseif ($employee->pfEligible())
                        <span class="badge bg-success">@lang('Contributing')</span>
                    @else
                        <span class="badge bg-warning text-dark">@lang('Still qualifying')</span>
                    @endif
                </dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Current Balance')</dt>
                <dd class="col-6 col-md-4 fw-semibold fs-5">
                    {{ gs('cur_sym') }}{{ number_format($balance, 2) }}
                </dd>
            </dl>

            @include('admin.hr.providentfunds.inc.report_bar')
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                @include($table)
            </div>
        </div>
    </div>
@endsection

@include('admin.hr.providentfunds.inc.report_style')
