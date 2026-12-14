<div class="team-contact">
    @if(!empty($m['mobile']))<a href="tel:{{ preg_replace('/[^\d+]/', '', $m['mobile']) }}">Mobile: {{ $m['mobile'] }}</a>@endif
    @if(!empty($m['email']))<a href="mailto:{{ $m['email'] }}">Email: {{ $m['email'] }}</a>@endif
</div>
