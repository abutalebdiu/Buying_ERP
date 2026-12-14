{{-- The table alone, so the ajax endpoint can return just this. --}}
@php $show = fn ($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : ($v === null ? '—' : (string) $v); @endphp
<table class="table table-bordered table-hover align-middle">
    <thead>
        <tr>
            <th>@lang('Time')</th>
            <th>@lang('By')</th>
            <th>@lang('Action')</th>
            <th>@lang('Record')</th>
            <th>@lang('Changes')</th>
            <th>@lang('From')</th>
        </tr>
    </thead>
    <tbody>
        @forelse($logs as $log)
            @php $columns = array_keys(($log->old_values ?? []) + ($log->new_values ?? [])); @endphp
            <tr>
                <td class="text-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                <td>{{ $log->actor }}@if (!$log->admin_id) <small class="text-muted">(@lang('employee'))</small>@endif</td>
                <td>{{ __(ucfirst($log->event)) }}</td>
                <td class="text-nowrap">{{ $log->model }} #{{ $log->record_id }}</td>
                <td>
                    <details>
                        <summary>{{ count($columns) }} @lang('field(s)')</summary>
                        <table class="table table-sm mb-0 mt-1">
                            <thead>
                                <tr><th>@lang('Field')</th><th>@lang('Before')</th><th>@lang('After')</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($columns as $column)
                                    <tr>
                                        <td>{{ $column }}</td>
                                        <td class="text-break">{{ $show($log->old_values[$column] ?? null) }}</td>
                                        <td class="text-break">{{ $show($log->new_values[$column] ?? null) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </details>
                </td>
                <td class="small text-muted">{{ $log->route }}<br>{{ $log->ip }}</td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="6">@lang('No Data Found')</td>
            </tr>
        @endforelse
    </tbody>
</table>

{{ $logs->links() }}
