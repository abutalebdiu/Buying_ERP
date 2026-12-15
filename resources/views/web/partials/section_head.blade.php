{{-- Heading of a page section. Pass ['head' => [...]] with data (a section's content), or kicker / title / text.
     Everything comes in through $head, so nothing from the page around it leaks in (an @include sees the parent's variables). --}}
@php
    $h = $head ?? [];
    $pick = fn ($k, $field) => array_key_exists($k, $h) ? $h[$k] : \App\Lib\Site::t($h['data'] ?? null, $field);
    $kicker = $pick('kicker', 'kicker');
    $title = $pick('title', 'title');
    $text = $pick('text', 'description');
    $center = $h['center'] ?? false;
    $light = $h['light'] ?? false;
@endphp
@if($kicker || $title)
<div @class(['xs-head', 'xs-head-center' => $center, 'xs-head-light' => $light])>
    @if($kicker)<span class="xs-kicker">{{ $kicker }}</span>@endif
    @if($title)<h2>{{ $title }}</h2>@endif
    @if($text)<p>{{ $text }}</p>@endif
</div>
@endif
