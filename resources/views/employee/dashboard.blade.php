@extends('employee.layouts.app')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-1">
        <h5 class="mb-0">@lang('Welcome'), {{ $employee->name }}</h5>
        <span class="text-muted small">{{ $employee->designation ? $employee->designation . ' · ' : '' }}@lang('Employee ID'): {{ $employee->emp_id }}</span>
    </div>

    <div class="card mb-3 border-start border-4 border-success">
        <div class="card-body">@include('employee.partials.checkin')</div>
    </div>

    <div class="row g-3 mb-3">
        @foreach ([
            ['Present this month', $summary['present'], $summary['late'] ? $summary['late'] . ' ' . __('late') : '', 'bi-calendar-check', 'success'],
            ['Leave this month', $summary['leave'], $summary['leaveYear'] . ' ' . __('days this year'), 'bi-calendar-x', 'info'],
            ['Loan still owed', number_format($money['loan'], 2), __('Advance this month') . ' ' . number_format($money['advance'], 2), 'bi-cash-stack', 'warning'],
            ['Conveyance to receive', number_format($money['conveyance'], 2), __('Provident fund') . ' ' . number_format($money['pf'], 2), 'bi-signpost-2', 'primary'],
        ] as [$label, $value, $hint, $icon, $tone])
            <div class="col-6 col-xl-3">
                <div class="card h-100 mb-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between"><span class="text-muted small">{{ __($label) }}</span><i class="bi {{ $icon }} text-{{ $tone }}"></i></div>
                        <div class="fs-4 fw-bold">{{ $value }}</div>
                        <small class="text-muted">{{ $hint }}</small>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card mb-3">
        <div class="card-header"><h6 class="mb-0">@lang('New Request')</h6></div>
        <div class="card-body">
            <div class="row g-2">
                @foreach ([
                    ['employee.requisition.create', 'requisition', 'bi-box-seam', 'Requisition'],
                    ['employee.conveyance.index', 'conveyance', 'bi-signpost-2', 'Conveyance'],
                    ['employee.leave.index', 'leave', 'bi-calendar-x', 'Leave'],
                    ['employee.attendance.index', 'attendance', 'bi-clock-history', 'Attendance Correction'],
                    ['employee.expense.create', 'expense', 'bi-receipt', 'Expense Claim'],
                    ['employee.money.index', 'advance', 'bi-wallet2', 'Salary Advance'],
                    ['employee.money.index', 'loan', 'bi-cash-stack', 'Loan'],
                    ['employee.quotation.create', 'quotation', 'bi-file-earmark-text', 'Quotation'],
                    ['employee.serviceinvoice.create', 'serviceinvoice', 'bi-tools', 'Service Bill'],
                ] as [$route, $type, $icon, $label])
                    @continue(in_array($type, ['requisition', 'quotation'], true) && ! \App\Support\OldSales::open())
                    <div class="col-6 col-md-4 col-xl-3">
                        <a href="{{ route($route) }}" class="btn btn-outline-primary w-100 h-100 text-start py-3 position-relative">
                            <i class="bi {{ $icon }} me-1"></i> {{ __($label) }}
                            @if ($counts[$type])
                                <span class="badge bg-warning text-dark float-end" title="@lang('Waiting')">{{ $counts[$type] }}</span>
                            @endif
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0">@lang('My Latest Requests')</h6></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>@lang('Date')</th><th>@lang('Type')</th><th>@lang('Request')</th><th>@lang('Status')</th></tr></thead>
                    <tbody>
                        @forelse ($recent as $item)
                            <tr>
                                <td class="text-nowrap">{{ $item['row']->created_at?->format('d M') }}</td>
                                <td class="text-nowrap"><i class="bi {{ $item['config']['icon'] }}"></i> {{ __($item['config']['label']) }}</td>
                                <td style="white-space: normal">{{ \App\Lib\EmployeeRequests::describe($item['type'], $item['row']) }}</td>
                                <td>@include('employee.partials.state', ['state' => $item['state'], 'note' => $item['row']->admin_note])</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">@lang('Nothing submitted yet')</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
