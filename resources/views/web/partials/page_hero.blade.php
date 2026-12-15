{{-- Top band of an inner page: ['head' => [kicker, title, text, trail, crumb]]. All in $head so nothing leaks in from the page. --}}
@php
    $h = $head ?? [];
    $kicker = $h['kicker'] ?? null;
    $title = $h['title'] ?? '';
    $text = $h['text'] ?? null;
    $trail = $h['trail'] ?? [];
    $crumb = $h['crumb'] ?? null;
@endphp
<section class="xs-page-hero">
    <div class="container">
        <nav class="xs-crumbs" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ route('home') }}">{{ __('Home') }}</a>
            @foreach($trail as [$label, $url])
                <i class="bi bi-chevron-right"></i><a href="{{ $url }}">{{ $label }}</a>
            @endforeach
            <i class="bi bi-chevron-right"></i><span>{{ $crumb ?? $title }}</span>
        </nav>
        @if($kicker ?? null)<span class="xs-kicker xs-kicker-light">{{ $kicker }}</span>@endif
        <h1>{{ $title }}</h1>
        @if($text ?? null)<p>{{ $text }}</p>@endif
    </div>
</section>
