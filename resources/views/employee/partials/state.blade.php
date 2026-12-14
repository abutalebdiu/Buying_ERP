{{-- Expects: $state (Pending|Approved|Rejected), $note --}}
<span class="badge bg-{{ ['Pending' => 'warning text-dark', 'Rejected' => 'danger'][$state] ?? 'success' }}">{{ __($state) }}</span>
@if (!empty($note))
    <small class="d-block text-muted" style="white-space: normal">{{ $note }}</small>
@endif
