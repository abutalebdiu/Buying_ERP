{{-- Expects: $today (Attendance|null) --}}
<div class="d-flex flex-wrap gap-3 align-items-center">
    <div class="me-auto">
        <div class="text-muted small">{{ now()->format('l, d F Y') }}</div>
        <div class="fs-5">
            @lang('In'): <strong>{{ $today?->in_time ? date('h:i A', strtotime($today->in_time)) : '—' }}</strong>
            &nbsp; @lang('Out'): <strong>{{ $today?->out_time ? date('h:i A', strtotime($today->out_time)) : '—' }}</strong>
            @if ($today?->total_hour) <small class="text-muted">({{ $today->total_hour }} @lang('hours'))</small> @endif
        </div>
    </div>
    @if ($today && in_array($today->status, ['Leave', 'Medical_leave']) && !$today->in_time)
        <span class="badge bg-info fs-6">@lang('On leave today')</span>
    @elseif (!$today?->in_time)
        <form action="{{ route('employee.attendance.checkin') }}" method="POST">@csrf
            <button class="btn btn-success btn-lg"><i class="bi bi-box-arrow-in-right"></i> @lang('Check In')</button>
        </form>
    @elseif (!$today->out_time)
        <form action="{{ route('employee.attendance.checkout') }}" method="POST">@csrf
            <button class="btn btn-warning btn-lg"><i class="bi bi-box-arrow-right"></i> @lang('Check Out')</button>
        </form>
    @else
        <span class="badge bg-success fs-6"><i class="bi bi-check-circle"></i> @lang('Done for today')</span>
    @endif
</div>
