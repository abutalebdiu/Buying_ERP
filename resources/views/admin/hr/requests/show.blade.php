@extends('admin.layouts.app', ['title' => 'Review Request'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php
        $money = fn ($v) => number_format((float) $v, 2);
        $status = $row->{$config['column']} === 'Cancel' ? 'Rejected' : $row->{$config['column']};
        $input = fn ($name, $default) => old($name, $default);
        $time = fn ($v) => $v ? substr($v, 0, 5) : '';
    @endphp

    @include('admin.orders.documents.errors')

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi {{ $config['icon'] }}"></i></span><div><h5 class="erp-title">{{ __($config['label']) }} — {{ $employee?->name }}</h5></div></div>
            <span class="badge bg-{{ ['Pending' => 'warning', 'Rejected' => 'danger'][$status] ?? 'success' }}">{{ __($pending ? 'Pending' : ($status === 'Rejected' ? 'Rejected' : 'Approved')) }}</span>
            <a href="{{ route('admin.employeerequest.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-list-ul"></i> @lang('All Requests')</a>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4"><small class="text-muted d-block">@lang('Employee')</small>{{ $employee?->name }} ({{ $employee?->emp_id }})</div>
                <div class="col-md-4"><small class="text-muted d-block">@lang('Submitted')</small>{{ $row->created_at?->format('d M Y, h:i A') }}</div>
                <div class="col-md-4"><small class="text-muted d-block">@lang('Asked for')</small>{{ \App\Lib\EmployeeRequests::describe($type, $row) }}</div>
                @if ($type === 'conveyance')
                    <div class="col-md-4"><small class="text-muted d-block">@lang('Transport')</small>{{ $row->transport ?: '—' }}</div>
                    <div class="col-md-4"><small class="text-muted d-block">@lang('Claimed')</small>{{ $money($row->claimed_amount ?? $row->amount) }}</div>
                @endif
                @php $why = $row->reason ?? $row->note ?? null; @endphp
                @if ($why)
                    <div class="col-12"><small class="text-muted d-block">@lang('Employee note')</small>{{ $why }}</div>
                @endif
                @if ($type === 'loan' || $type === 'advance')
                    <div class="col-12 small text-muted">@lang('Monthly salary') {{ $money($employee?->grosssalary($employee->id)) }} · @lang('Loan still owed') {{ $money($employee?->loandue($employee->id)) }}</div>
                @endif
                @if (!$pending && $row->admin_note)
                    <div class="col-12"><small class="text-muted d-block">@lang('Reviewer note')</small>{{ $row->admin_note }}</div>
                @endif
            </div>
        </div>
    </div>

    @if ($pending)
        <form action="{{ route('admin.employeerequest.approve', [$type, $row->id]) }}" method="POST">
            @csrf
            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('Approve') <small class="text-muted">(@lang('change anything that needs changing first'))</small></h6></div>
                <div class="card-body">
                    <div class="row g-3">
                        @if ($type === 'conveyance')
                            <div class="col-md-4"><label class="form-label" for="amount">@lang('Approved Amount')</label>
                                <input id="amount" type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ $input('amount', $row->amount) }}" required></div>
                            <div class="col-md-4"><label class="form-label" for="date">@lang('Date')</label>
                                <input id="date" type="date" name="date" class="form-control" value="{{ $input('date', $row->date) }}" required></div>
                        @elseif ($type === 'leave')
                            <div class="col-md-4"><label class="form-label" for="approved_start_date">@lang('Leave From')</label>
                                <input id="approved_start_date" type="date" name="approved_start_date" class="form-control" value="{{ $input('approved_start_date', $row->start_date) }}" required></div>
                            <div class="col-md-4"><label class="form-label" for="approved_end_date">@lang('Leave To')</label>
                                <input id="approved_end_date" type="date" name="approved_end_date" class="form-control" value="{{ $input('approved_end_date', $row->end_time) }}" required></div>
                        @elseif ($type === 'attendance')
                            <div class="col-md-3"><label class="form-label" for="in_time">@lang('In Time')</label>
                                <input id="in_time" type="time" name="in_time" class="form-control" value="{{ $input('in_time', $time($row->in_time)) }}" required></div>
                            <div class="col-md-3"><label class="form-label" for="out_time">@lang('Out Time')</label>
                                <input id="out_time" type="time" name="out_time" class="form-control" value="{{ $input('out_time', $time($row->out_time)) }}"></div>
                            <div class="col-md-3"><label class="form-label" for="status">@lang('Status')</label>
                                <select id="status" name="status" class="form-select">
                                    @foreach (['Present', 'Late'] as $option)
                                        <option value="{{ $option }}" @selected(old('status', 'Present') === $option)>{{ __($option) }}</option>
                                    @endforeach
                                </select></div>
                        @else
                            <div class="col-md-3"><label class="form-label" for="amount_2">@lang('Amount to pay')</label>
                                <input id="amount_2" type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ $input('amount', $row->amount) }}" required></div>
                            @if ($type === 'loan')
                                <div class="col-md-3"><label class="form-label" for="total_amount">@lang('Total to repay') <small class="text-muted">(@lang('with interest'))</small></label>
                                    <input id="total_amount" type="number" step="0.01" min="0.01" name="total_amount" class="form-control" value="{{ $input('total_amount', $row->total_amount) }}" required></div>
                                <div class="col-md-3"><label class="form-label" for="monthly_settlement">@lang('Monthly Instalment')</label>
                                    <input id="monthly_settlement" type="number" step="0.01" min="0.01" name="monthly_settlement" class="form-control" value="{{ $input('monthly_settlement', $row->monthly_settlement) }}" required></div>
                            @endif
                            <div class="col-md-3"><label class="form-label" for="date_2">@lang('Payment Date')</label>
                                <input id="date_2" type="date" name="date" class="form-control" value="{{ $input('date', date('Y-m-d')) }}" required></div>
                            <div class="col-md-3"><label class="form-label">{{ $type === 'loan' ? __('First instalment month') : __('Deduct from salary of') }}</label>
                                @php $monthField = $type === 'loan' ? 'start_month_id' : 'month_id'; @endphp
                                <select name="{{ $monthField }}" class="form-select" required>
                                    @foreach ($months as $month)
                                        <option value="{{ $month->id }}" @selected((int) old($monthField, $row->$monthField ?: date('n')) === $month->id)>{{ $month->name }}</option>
                                    @endforeach
                                </select></div>
                            <div class="col-md-3"><label class="form-label" for="year_id">@lang('Year')</label>
                                <select id="year_id" name="year_id" class="form-select" required>
                                    @foreach ($years as $year)
                                        <option value="{{ $year->id }}" @selected((int) old('year_id', $row->year_id) === $year->id)>{{ $year->name }}</option>
                                    @endforeach
                                </select></div>
                            <x-method-account-fields />
                        @endif
                        <div class="col-12"><label class="form-label" for="admin_note">@lang('Note to employee') <small class="text-muted">(@lang('optional'))</small></label>
                            <input id="admin_note" type="text" name="admin_note" class="form-control" maxlength="500" value="{{ old('admin_note') }}"></div>
                    </div>
                </div>
                <div class="card-footer"><button class="btn btn-success"><i class="bi bi-check-lg"></i> @lang('Approve')</button></div>
            </div>
        </form>

        <form action="{{ route('admin.employeerequest.reject', [$type, $row->id]) }}" method="POST">
            @csrf
            <div class="card">
                <div class="card-body">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-9"><label class="form-label" for="admin_note_2">@lang('Reason for rejecting')</label>
                            <input id="admin_note_2" type="text" name="admin_note" class="form-control" maxlength="500" required></div>
                        <div class="col-md-3"><button class="btn btn-outline-danger w-100"><i class="bi bi-x-lg"></i> @lang('Reject')</button></div>
                    </div>
                </div>
            </div>
        </form>
    @endif
    </div>
@endsection
