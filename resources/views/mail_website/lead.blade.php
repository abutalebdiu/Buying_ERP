<h2>New website lead</h2>
<table cellpadding="6" cellspacing="0" border="1" style="border-collapse:collapse">
    <tr><th align="left">Type</th><td>{{ \App\Models\Website\WebsiteLead::TYPES[$lead->type ?? ''] ?? $lead->type }}</td></tr>
    <tr><th align="left">Name</th><td>{{ $lead->name }}</td></tr>
    <tr><th align="left">Phone</th><td>{{ $lead->phone ?: '-' }}</td></tr>
    <tr><th align="left">Email</th><td>{{ $lead->email ?: '-' }}</td></tr>
    <tr><th align="left">Company</th><td>{{ $lead->company ?: '-' }}</td></tr>
    <tr><th align="left">Subject</th><td>{{ $lead->subject }}</td></tr>
    <tr><th align="left">Product</th><td>{{ $lead->product_name ?: '-' }}</td></tr>
    <tr><th align="left">Message</th><td>{!! nl2br(e($lead->message ?: '-')) !!}</td></tr>
    <tr><th align="left">Came from</th><td>{{ $lead->source }}</td></tr>
</table>
<p><a href="{{ route('admin.websitelead.show', $lead->id) }}">Open this lead in the admin panel</a></p>
