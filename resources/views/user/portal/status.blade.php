{{-- A small coloured badge for a portal status word. --}}
@php
    $v = strtolower((string) $value);
    $tone = match (true) {
        in_array($v, ['approved', 'pass', 'passed', 'accepted', 'shipped', 'closed', 'done', 'confirmed', 'final'], true) => 'success',
        in_array($v, ['approved_with_comments', 'resubmit', 'pending', 'in production', 'issued', 'waiting'], true) => 'warning',
        in_array($v, ['rejected', 'fail', 'failed', 'declined', 'cancelled', 'late'], true) => 'danger',
        default => 'secondary',
    };
@endphp
<span class="badge bg-{{ $tone }}">{{ __($label ?? ucfirst(str_replace('_', ' ', (string) $value))) }}</span>
