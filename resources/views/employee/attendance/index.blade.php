@extends('employee.layouts.app')

@section('content')
    @include('employee.partials.errors')

    <div class="card mb-3 border-start border-4 border-success">
        <div class="card-body">@include('employee.partials.checkin')</div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header d-flex flex-wrap gap-2 align-items-center">
                    <h6 class="mb-0 me-auto">@lang('Attendance')</h6>
                    <form method="GET" class="d-flex gap-2">
                        <input type="month" name="month" class="form-control form-control-sm" value="{{ $month }}" aria-label="@lang('Month')">
                        <button class="btn btn-sm btn-primary">@lang('Show')</button>
                    </form>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-3 mb-2 small">
                        @foreach (['Present', 'Late', 'Absent', 'Leave', 'Medical_leave', 'Short_leave', 'Holiday', 'Weekend'] as $status)
                            @if ($n = $days->where('status', $status)->count())
                                <span><strong>{{ $n }}</strong> {{ __(str_replace('_', ' ', $status)) }}</span>
                            @endif
                        @endforeach
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>@lang('Date')</th><th>@lang('In')</th><th>@lang('Out')</th><th>@lang('Hours')</th><th>@lang('Status')</th></tr></thead>
                            <tbody>
                                @forelse ($days as $day)
                                    <tr>
                                        <td class="text-nowrap">{{ date('d M, D', strtotime($day->date)) }}</td>
                                        <td>{{ $day->in_time ? date('h:i A', strtotime($day->in_time)) : '—' }}</td>
                                        <td>{{ $day->out_time ? date('h:i A', strtotime($day->out_time)) : '—' }}</td>
                                        <td>{{ $day->total_hour ?: '—' }}</td>
                                        <td><span class="badge bg-{{ ['Present' => 'success', 'Late' => 'warning text-dark', 'Absent' => 'danger'][$day->status] ?? 'info' }}">{{ __(str_replace('_', ' ', $day->status)) }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-3">@lang('No attendance in this month')</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="px-3">{{ $days->links() }}</div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('Ask for a Correction')</h6></div>
                <div class="card-body">
                    <form action="{{ route('employee.attendance.store') }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-12"><label class="form-label" for="date">@lang('Date')</label>
                            <input id="date" type="date" name="date" class="form-control" max="{{ date('Y-m-d') }}" value="{{ old('date') }}" required></div>
                        <div class="col-6"><label class="form-label" for="in_time">@lang('In Time')</label>
                            <input id="in_time" type="time" name="in_time" class="form-control" value="{{ old('in_time') }}" required></div>
                        <div class="col-6"><label class="form-label" for="out_time">@lang('Out Time')</label>
                            <input id="out_time" type="time" name="out_time" class="form-control" value="{{ old('out_time') }}"></div>
                        <div class="col-12"><label class="form-label" for="reason">@lang('Reason')</label>
                            <textarea id="reason" name="reason" class="form-control" rows="2" maxlength="500" required placeholder="@lang('Forgot to check in, field work…')">{{ old('reason') }}</textarea></div>
                        <div class="col-12"><button class="btn btn-primary w-100">@lang('Send for Approval')</button></div>
                    </form>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('My Correction Requests')</h6></div>
                <ul class="list-group list-group-flush">
                    @forelse ($requests as $row)
                        <li class="list-group-item d-flex justify-content-between gap-2">
                            <div>
                                <strong>{{ $row->date }}</strong>
                                <small class="d-block text-muted">{{ substr($row->in_time, 0, 5) }} – {{ substr((string) $row->out_time, 0, 5) ?: '—' }} · {{ $row->reason }}</small>
                                @include('employee.partials.state', ['state' => $row->status, 'note' => $row->admin_note])
                            </div>
                            @if ($row->status === 'Pending')
                                <div>@include('employee.partials.withdraw', ['action' => route('employee.attendance.destroy', $row->id)])</div>
                            @endif
                        </li>
                    @empty
                        <li class="list-group-item text-muted">@lang('Nothing submitted yet')</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection
