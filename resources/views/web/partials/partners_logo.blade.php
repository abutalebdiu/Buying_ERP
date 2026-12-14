{{-- One partner logo card. Expects $partner. --}}
@if($partner['url'])<a class="partner-logo" href="{{ $partner['url'] }}" target="_blank" rel="noopener" title="{{ $partner['name'] }}">@else<div class="partner-logo" title="{{ $partner['name'] }}">@endif
    @if($partner['logo'])<img src="{{ $partner['logo'] }}" alt="{{ $partner['name'] }}" loading="lazy" decoding="async">@else<strong>{{ $partner['name'] }}</strong>@endif
@if($partner['url'])</a>@else</div>@endif
