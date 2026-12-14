@extends('employee.layouts.app')

@section('content')
    @include('employee.partials.errors')
    @php $state = fn ($s) => \App\Http\Controllers\Employee\DashboardController::state($s); @endphp

    <div class="row g-3">
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('Salary Advance')</h6></div>
                <div class="card-body">
                    <form action="{{ route('employee.money.advance') }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-md-4"><label class="form-label" for="amount">@lang('Amount')</label>
                            <input id="amount" type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ old('amount') }}" required>
                            @if ($salary > 0)<small class="text-muted">@lang('Up to') {{ number_format($salary, 2) }}</small>@endif</div>
                        <div class="col-md-5"><label class="form-label" for="month_id">@lang('Deduct from salary of')</label>
                            <select id="month_id" name="month_id" class="form-select" required>
                                @foreach ($months as $month)
                                    <option value="{{ $month->id }}" @selected((int) old('month_id', date('n')) === $month->id)>{{ $month->name }}</option>
                                @endforeach
                            </select></div>
                        <div class="col-md-3"><label class="form-label" for="year">@lang('Year')</label>
                            <select id="year" name="year" class="form-select">
                                @foreach ([date('Y'), date('Y') + 1] as $year)
                                    <option value="{{ $year }}" @selected((int) old('year', date('Y')) === (int) $year)>{{ $year }}</option>
                                @endforeach
                            </select></div>
                        <div class="col-12"><label class="form-label" for="note">@lang('Reason')</label>
                            <input id="note" type="text" name="note" class="form-control" maxlength="500" value="{{ old('note') }}" required></div>
                        <div class="col-12"><button class="btn btn-primary w-100">@lang('Request Advance')</button></div>
                    </form>
                </div>
                <div class="table-responsive px-3 pb-3">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>@lang('Date')</th><th class="text-end">@lang('Amount')</th><th>@lang('Status')</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($advances as $row)
                                <tr>
                                    <td>{{ $row->date }}<small class="d-block text-muted">{{ $row->note }}</small></td>
                                    <td class="text-end">{{ number_format($row->amount, 2) }}</td>
                                    <td>@include('employee.partials.state', ['state' => $state($row->status), 'note' => $row->admin_note])</td>
                                    <td>@if ($row->status === 'Pending') @include('employee.partials.withdraw', ['action' => route('employee.money.destroy', ['advance', $row->id])]) @endif</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted">@lang('Nothing yet')</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    {{ $advances->links() }}
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('Loan')</h6></div>
                <div class="card-body">
                    <form action="{{ route('employee.money.loan') }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-md-6"><label class="form-label" for="loan_amount">@lang('Loan Amount')</label>
                            <input id="loan_amount" type="number" step="0.01" min="0.01" name="loan_amount" class="form-control" value="{{ old('loan_amount') }}" required></div>
                        <div class="col-md-6"><label class="form-label" for="monthly_settlement">@lang('Monthly Instalment')</label>
                            <input id="monthly_settlement" type="number" step="0.01" min="0.01" name="monthly_settlement" class="form-control" value="{{ old('monthly_settlement') }}" required></div>
                        <div class="col-12"><label class="form-label" for="loan_note">@lang('Reason')</label>
                            <input id="loan_note" type="text" name="loan_note" class="form-control" maxlength="500" value="{{ old('loan_note') }}" required></div>
                        <div class="col-12"><button class="btn btn-primary w-100">@lang('Request Loan')</button></div>
                    </form>
                </div>
                <div class="table-responsive px-3 pb-3">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>@lang('Date')</th><th class="text-end">@lang('To Repay')</th><th class="text-end">@lang('Remaining')</th><th>@lang('Status')</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($loans as $row)
                                <tr>
                                    <td>{{ $row->date }}<small class="d-block text-muted">@lang('Instalment') {{ number_format($row->monthly_settlement, 2) }}</small>
                                        <small class="d-block text-muted">{{ $row->note }}</small></td>
                                    <td class="text-end">{{ number_format($row->total_amount, 2) }}</td>
                                    <td class="text-end">{{ isset($positions[$row->id]) ? number_format($positions[$row->id]['remaining'], 2) : '—' }}</td>
                                    <td>@include('employee.partials.state', ['state' => $state($row->status), 'note' => $row->admin_note])</td>
                                    <td>@if ($row->status === 'Pending') @include('employee.partials.withdraw', ['action' => route('employee.money.destroy', ['loan', $row->id])]) @endif</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">@lang('Nothing yet')</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    {{ $loans->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection
