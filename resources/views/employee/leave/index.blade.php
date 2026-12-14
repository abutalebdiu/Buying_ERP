@extends('employee.layouts.app')

@section('content')
    @include('employee.partials.errors')
    <div class="row g-3">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('Apply for Leave')</h6></div>
                <div class="card-body">
                    <form action="{{ route('employee.leave.store') }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-12"><label class="form-label" for="leave_type_id">@lang('Leave Type')</label>
                            <select id="leave_type_id" name="leave_type_id" class="form-select" required>
                                <option value="">@lang('Select')</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type->id }}" @selected((string) old('leave_type_id') === (string) $type->id)>{{ $type->name }}</option>
                                @endforeach
                            </select></div>
                        <div class="col-6"><label class="form-label" for="from">@lang('From')</label>
                            <input type="date" name="start_date" id="from" class="form-control" value="{{ old('start_date') }}" required></div>
                        <div class="col-6"><label class="form-label" for="to">@lang('To')</label>
                            <input type="date" name="end_date" id="to" class="form-control" value="{{ old('end_date') }}" required></div>
                        <div class="col-12 small text-muted" id="dayCount"></div>
                        <div class="col-12"><label class="form-label" for="reason">@lang('Reason')</label>
                            <textarea id="reason" name="reason" class="form-control" rows="3" maxlength="1000" required>{{ old('reason') }}</textarea></div>
                        <div class="col-12"><button class="btn btn-primary w-100">@lang('Send for Approval')</button></div>
                    </form>
                </div>
            </div>
            @if ($taken->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h6 class="mb-0">@lang('Approved this year')</h6></div>
                    <ul class="list-group list-group-flush">
                        @foreach ($taken as $name => $count)
                            <li class="list-group-item d-flex justify-content-between"><span>{{ $name }}</span><strong>{{ $count }} @lang('days')</strong></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('My Applications')</h6></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead><tr><th>@lang('Type')</th><th>@lang('Asked')</th><th>@lang('Days')</th><th>@lang('Reason')</th><th>@lang('Status')</th><th></th></tr></thead>
                            <tbody>
                                @forelse ($rows as $row)
                                    <tr>
                                        <td>{{ $row->leavetype?->name }}</td>
                                        <td class="text-nowrap">{{ $row->start_date }} → {{ $row->end_time }}
                                            @if ($row->status === 'Approved' && ($row->approved_start_date !== $row->start_date || $row->approved_end_time !== $row->end_time))
                                                <small class="d-block text-success">@lang('Approved'): {{ $row->approved_start_date }} → {{ $row->approved_end_time }}</small>
                                            @endif
                                        </td>
                                        <td>{{ $row->day }}</td>
                                        <td style="white-space: normal">{{ $row->reason }}</td>
                                        <td>@include('employee.partials.state', ['state' => $row->status, 'note' => $row->admin_note])</td>
                                        <td>@if ($row->status === 'Pending') @include('employee.partials.withdraw', ['action' => route('employee.leave.destroy', $row->id)]) @endif</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-3">@lang('Nothing submitted yet')</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $rows->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        $('#from, #to').on('change', function () {
            var a = new Date($('#from').val()), b = new Date($('#to').val());
            var n = Math.round((b - a) / 86400000) + 1;
            $('#to').attr('min', $('#from').val());
            $('#dayCount').text(n > 0 ? n + ' ' + @json(__('day(s)')) : '');
        });
    </script>
@endpush
