@extends('web.layouts.master')

@php
    $homeMetaDescription = \Illuminate\Support\Str::limit(
        strip_tags(@$hero->description ?: @$software->description ?: ''),
        150,
        '…',
        true
    ) ?: 'Technology and automation solutions for the Bangladesh apparel and textile industries.';
@endphp
@section('meta_description', $homeMetaDescription)

@push('styles')
    @if($hero)
        <link rel="preload" as="image" href="{{ @$hero->poster && is_file(public_path('assets/images/frontend/hero_section/' . $hero->poster)) ? asset('assets/images/frontend/hero_section/' . $hero->poster) : asset('assets/web/images/automation-software.jpg') }}">
    @endif
@endpush

@section('content')
@if($hero)
@php
    $heroPosterPath = @$hero->poster ? 'assets/images/frontend/hero_section/' . $hero->poster : null;
    $heroPoster = $heroPosterPath && is_file(public_path($heroPosterPath)) ? asset($heroPosterPath) : asset('assets/web/images/automation-software.jpg');
    $heroVideoPath = @$hero->video ? 'assets/videos/frontend/hero_section/' . basename($hero->video) : null;
    $heroVideo = $heroVideoPath && is_file(public_path($heroVideoPath))
        ? asset($heroVideoPath)
        : asset('assets/web/videos/garments-software-hero.mp4');
    $industries = array_values(array_filter(array_map('trim', preg_split('/[*•|,]/u', (string) @$hero->industries))));
@endphp
<section class="home-hero">
    <video class="home-hero-video" muted loop playsinline preload="none" poster="{{ $heroPoster }}" aria-hidden="true">
        <source src="{{ $heroVideo }}" type="video/mp4">
    </video>
    <div class="home-hero-shade" aria-hidden="true"></div>
    <div class="fabric-layer" data-fabric="hero" aria-hidden="true"></div>

    <div class="home-hero-inner">
        <div class="home-hero-copy">
            @if(@$hero->kicker)<span class="eyebrow eyebrow-light" data-hero-item>{{ $hero->kicker }}</span>@endif
            <h1 data-hero-title>
                @foreach(array_filter([@$hero->title_line_one, @$hero->title_line_two, @$hero->title_line_three]) as $line)
                    <span class="line"><span>{{ $line }}</span></span>
                @endforeach
            </h1>
            @if(@$hero->description)
                <p class="home-hero-lead" data-hero-item>{{ \Illuminate\Support\Str::limit($hero->description, 230) }}</p>
            @endif
            <div class="home-hero-actions" data-hero-item>
                <a href="{{ url(@$hero->primary_url ?: '/contact') }}" class="btn-dna btn-accent">{{ @$hero->primary_button ?: 'Request an Offer' }}</a>
                {{-- Both CMS buttons currently point at /contact; a second link to the same page wastes the slot. --}}
                @if(@$hero->secondary_button && trim((string) (@$hero->secondary_url ?: 'contact'), '/') !== trim((string) (@$hero->primary_url ?: 'contact'), '/'))
                    <a href="{{ url($hero->secondary_url ?: '/contact') }}" class="btn-dna btn-ghost-light">{{ $hero->secondary_button }}</a>
                @else
                    <a href="{{ route('products') }}" class="btn-dna btn-ghost-light">Explore products</a>
                @endif
            </div>
        </div>
        @if($industries)
            <ul class="home-hero-industries" data-hero-item aria-label="Industries we serve">
                @foreach($industries as $industry)<li>{{ $industry }}</li>@endforeach
            </ul>
        @endif
    </div>

    <button class="hero-video-toggle" type="button" aria-label="Play background video" aria-pressed="false">
        <span class="play-icon" aria-hidden="true"></span>
    </button>
    <a href="#home-stats" class="scroll-cue" aria-label="Scroll to content"><span></span></a>
</section>

@if(count($stats))
<section class="home-stats" id="home-stats" aria-label="Tetra in numbers">
    <div class="home-stats-inner">
        @foreach($stats as $stat)
            <div class="stat" data-reveal>
                <strong><span data-count="{{ $stat['value'] }}">{{ $stat['value'] }}</span>{{ $stat['suffix'] }}</strong>
                <span>{{ $stat['label'] }}</span>
            </div>
        @endforeach
    </div>
</section>
@endif
@endif

@if($software)
@php
    $softwareImagePath = @$software->image ? 'assets/images/frontend/software_section/' . $software->image : null;
    $softwareImage = $softwareImagePath && is_file(public_path($softwareImagePath)) ? asset($softwareImagePath) : asset('assets/web/images/prod-dev-header-500x500.jpg');
    $partnerLogoPath = @$software->partner_logo ? 'assets/images/frontend/software_section/' . $software->partner_logo : null;
    $partnerLogo = $partnerLogoPath && is_file(public_path($partnerLogoPath)) ? asset($partnerLogoPath) : asset('assets/web/images/gemini-logo.png');
@endphp
<section class="dna-section home-software">
    <div class="dna-container split">
        <div class="split-media" data-reveal="left">
            <div class="media-frame" data-tilt>
                <img src="{{ $softwareImage }}" alt="{{ @$software->title }}" loading="lazy" decoding="async">
            </div>
            <div class="float-card float-logo"><img src="{{ $partnerLogo }}" alt="{{ @$software->badge_title ?: 'Partner logo' }}" loading="lazy" decoding="async"></div>
            @if(@$software->badge_title)
                <div class="float-card float-badge"><span>{{ @$software->badge_label }}</span><strong>{{ $software->badge_title }}</strong></div>
            @endif
        </div>
        <div class="split-copy" data-reveal>
            <span class="eyebrow">{{ @$software->label }}</span>
            <h2 class="h2">{{ @$software->title }}</h2>
            <p class="lead">{{ @$software->description }}</p>
            @if(count($softwarePoints))
                <ul class="check-grid">
                    @foreach($softwarePoints as $point)<li>{{ @$point->data_values->title }}</li>@endforeach
                </ul>
            @endif
            <div class="btn-row">
                <a href="{{ url(@$software->primary_url ?: '/contact') }}" class="btn-dna btn-primary">{{ @$software->primary_button ?: 'Request an Offer' }}</a>
                <a href="{{ url(@$software->secondary_url ?: '/products') }}" class="btn-dna btn-outline">{{ @$software->secondary_button ?: 'Discover Solutions' }}</a>
            </div>
        </div>
    </div>
</section>
@endif

@if($productContent && count($products))
<section class="dna-section dna-soft home-products" id="products">
    <div class="dna-container">
        <div class="section-head section-head-split" data-reveal>
            <div>
                <span class="eyebrow">{{ @$productContent->label }}</span>
                <h2 class="h2">{{ @$productContent->title }}</h2>
            </div>
            <a href="{{ route('products') }}" class="btn-dna btn-outline">View all products</a>
        </div>
        <div class="bento">
            @foreach($products as $product)
                <a class="product-tile {{ $loop->first ? 'is-feature' : '' }}" href="{{ $product['url'] }}" data-reveal>
                    <div class="product-tile-media"><img src="{{ $product['image'] }}" alt="{{ $product['name'] }}" loading="lazy" decoding="async"></div>
                    <div class="product-tile-body">
                        <span class="chip">{{ $product['category_names'][0] ?? $product['category'] }}</span>
                        <h3>{{ $product['name'] }}</h3>
                        <p>{{ \Illuminate\Support\Str::limit($product['description'], $loop->first ? 220 : 110) }}</p>
                        <span class="arrow-link">{{ $product['link_text'] }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

@if($catalog)
<section class="dna-section home-catalog">
    <div class="dna-container">
        <div class="catalog-panel" data-reveal>
            <div class="catalog-panel-copy">
                <span class="eyebrow eyebrow-light">{{ $catalog['label'] }}</span>
                <h2 class="h2">{{ $catalog['title'] }}</h2>
                <p>{{ $catalog['description'] }}</p>
                <a href="{{ $catalog['url'] }}" class="btn-dna btn-light" target="_blank" rel="noopener">{{ $catalog['button'] }}</a>
            </div>
            <a class="catalog-book {{ $catalog['cover'] ? 'has-cover' : '' }}" href="{{ $catalog['url'] }}" target="_blank" rel="noopener" aria-label="{{ $catalog['button'] }}" data-tilt>
                @if($catalog['cover'])
                    <img src="{{ $catalog['cover'] }}" alt="{{ $catalog['title'] }}" loading="lazy" decoding="async">
                @else
                    <span class="catalog-book-mark" aria-hidden="true">PDF</span>
                    <strong>{{ $catalog['title'] }}</strong>
                    <small>{{ $catalog['button'] }} &rarr;</small>
                @endif
            </a>
        </div>
    </div>
</section>
@endif

@if($eventContent && count($events))
<section class="dna-section dna-dark home-events">
    <div class="dna-container">
        <div class="section-head section-head-split" data-reveal>
            <div>
                <span class="eyebrow eyebrow-light">{{ @$eventContent->kicker }}</span>
                <h2 class="h2">{{ @$eventContent->title }}</h2>
            </div>
            <a href="{{ route('events') }}" class="btn-dna btn-ghost-light">All events</a>
        </div>
    </div>
    <div class="movie-slider">
        @foreach($events as $event)
            <div class="movie-slide">
                <img src="{{ $event['image'] }}" alt="{{ $event['title'] }}" loading="lazy" decoding="async">
                <div class="text">
                    <span>{{ $event['label'] }}</span>
                    <h3>{{ $event['title'] }}</h3>
                    <a href="{{ $event['url'] }}" class="btn-dna btn-light btn-sm">{{ $event['button'] }}</a>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endif
@endsection
