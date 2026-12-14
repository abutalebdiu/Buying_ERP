{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('Time')</th>
            <th>@lang('Panel')</th>
            <th>@lang('User')</th>
            <th>@lang('Result')</th>
            <th>@lang('IP')</th>
            <th>@lang('Browser')</th>
        </tr>
    </thead>
    <tbody>
        @forelse($logins as $item)
            <tr>
                <td class="text-nowrap">{{ $item->created_at?->format('d M Y H:i') }}</td>
                <td>{{ ucfirst($item->guard) }}</td>
                <td>{{ $item->username }}</td>
                <td>
                    <span @class(['badge', 'bg-success' => $item->event === 'login', 'bg-secondary' => $item->event === 'logout',
                        'bg-danger' => !in_array($item->event, ['login', 'logout'])])>{{ __(ucfirst($item->event)) }}</span>
                </td>
                <td>{{ $item->ip }}</td>
                <td class="small text-muted">{{ \Illuminate\Support\Str::limit($item->user_agent, 70) }}</td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="6">@lang('No Data Found')</td>
            </tr>
        @endforelse
    </tbody>
</table>

{{ $logins->links() }}
