{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table">
    <thead class="table-light">
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('Date')</th>
            <th>@lang('Name')</th>
            <th>@lang('Contact')</th>
            <th>@lang('About')</th>
            <th>@lang('Source')</th>
            <th>@lang('Status')</th>
        </tr>
    </thead>
    <tbody>
        @forelse($leads as $lead)
            <tr>
                <td>
                    <a href="{{ route('admin.websitelead.show', $lead->id) }}" class="btn btn-sm btn-outline-primary">@lang('Open')</a>
                </td>
                <td>{{ showDateTime($lead->created_at) }}</td>
                <td>
                    {{ $lead->name }}
                    @if($lead->company)<div class="small text-muted">{{ $lead->company }}</div>@endif
                </td>
                <td>
                    @if($lead->phone)
                        <div>
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $lead->phone) }}">{{ $lead->phone }}</a>
                            @if($lead->whatsappNumber())
                                <a href="https://wa.me/{{ $lead->whatsappNumber() }}" target="_blank" rel="noopener" class="ms-1" aria-label="WhatsApp {{ $lead->name }}"><i class="bi bi-whatsapp"></i></a>
                            @endif
                        </div>
                    @endif
                    @if($lead->email)<div><a href="mailto:{{ $lead->email }}">{{ $lead->email }}</a></div>@endif
                </td>
                <td class="text-wrap">
                    {{ \Illuminate\Support\Str::limit($lead->subject, 60) }}
                    <div class="small text-muted">@lang(\App\Models\Website\WebsiteLead::TYPES[$lead->type ?? ''] ?? $lead->type)</div>
                </td>
                <td>{{ $lead->source }}</td>
                <td>
                    <span class="badge bg-{{ ['New' => 'danger', 'Contacted' => 'warning', 'Won' => 'success', 'Lost' => 'secondary'][$lead->status] ?? 'secondary' }}">@lang($lead->status)</span>
                </td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="7">@lang('No Data Found')</td>
            </tr>
        @endforelse
    </tbody>
</table>

{{ $leads->links() }}
