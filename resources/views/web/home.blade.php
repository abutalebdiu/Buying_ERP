@extends('web.layouts.master')

@php
    use App\Lib\Site;
    $bg = Site::image('hero_section', @$hero->background);
    $title = Site::t($hero, 'title');
    $highlight = Site::t($hero, 'highlight');
    $tiles = $categories->take(4);
    $regions = collect($markets)->groupBy(fn ($m) => $m['region'] ? __($m['region']) : __('Other'));
@endphp

@section('content')
{{-- Top banner --}}
<section @class(['xs-hero', 'has-photo' => $bg]) @if($bg) style="--hero-photo:url('{{ $bg }}')" @endif>
    <div class="container xs-hero-in">
        <div class="xs-hero-copy">
            @if($k = Site::t($hero, 'kicker'))<span class="xs-pill"><i class="bi bi-globe2"></i> {{ $k }}</span>@endif
            <h1>{{ $title ?: Site::name() }} @if($highlight)<span class="xs-accent">{{ $highlight }}</span>@endif</h1>
            @if($d = Site::t($hero, 'description'))<p class="xs-hero-text">{{ $d }}</p>@endif
            <div class="xs-hero-actions">
                <a class="xs-btn xs-btn-accent xs-btn-lg" href="{{ route('inquiry') }}"><i class="bi bi-send"></i> {{ __('Send an Inquiry') }}</a>
                <a class="xs-btn xs-btn-ghost-light xs-btn-lg" href="{{ route('products') }}">{{ __('See Products') }} <i class="bi bi-arrow-right"></i></a>
            </div>
            @if($certificates)
                <div class="xs-hero-trust">
                    <span>{{ __('Factories audited for') }}</span>
                    @foreach(array_slice($certificates, 0, 5) as $c)<b>{{ $c['name'] }}</b>@endforeach
                </div>
            @endif
        </div>
        @if(!$bg && $tiles->isNotEmpty())
            <div class="xs-hero-visual" aria-hidden="true">
                <div class="xs-hero-grid">
                    @foreach($tiles as $t)
                        <div class="xs-hero-tile">
                            @if($t['image'])<img src="{{ $t['image'] }}" alt="">@else @include('web.partials.garment', ['icon' => $t['icon']]) @endif
                            <span>{{ $t['name'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="xs-float xs-float-a"><i class="bi bi-patch-check-fill"></i><div><b>{{ __('AQL inspection') }}</b><small>{{ __('Before every shipment') }}</small></div></div>
                @if($markets)
                    <div class="xs-float xs-float-b"><i class="bi bi-airplane-fill"></i><div><b>{{ count($markets) }}+ {{ __('countries') }}</b><small>{{ __('Shipped by sea and air') }}</small></div></div>
                @endif
            </div>
        @endif
    </div>
</section>

@if($stats->isNotEmpty())
<section class="xs-stats">
    <div class="container">
        <div class="xs-stats-grid">
            @foreach($stats as $s)
                <div class="xs-stat"><b>{{ $s['value'] }}</b><span>{{ $s['label'] }}</span></div>
            @endforeach
        </div>
    </div>
</section>
@endif

@if($categories->isNotEmpty())
<section class="xs-section">
    <div class="container">
        @include('web.partials.section_head', ['head' => ['data' => $productContent, 'kicker' => __('What we export'), 'title' => Site::t($productContent, 'title'), 'text' => Site::t($productContent, 'description')]])
        <div class="xs-cat-grid">
            @foreach($categories as $c)
                <a class="xs-cat" href="{{ route('products', ['category' => $c['id']]) }}">
                    <div class="xs-cat-icon">
                        @if($c['image'])<img src="{{ $c['image'] }}" alt="" loading="lazy">@else @include('web.partials.garment', ['icon' => $c['icon']]) @endif
                    </div>
                    <h3>{{ $c['name'] }}</h3>
                    @if($c['text'])<p>{{ Site::excerpt($c['text'], 110) }}</p>@endif
                    <span class="xs-link">{{ __('See styles') }} <i class="bi bi-arrow-right"></i></span>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

@if($products->isNotEmpty())
<section class="xs-section xs-section-tint">
    <div class="container">
        <div class="xs-head-row">
            @include('web.partials.section_head', ['head' => ['kicker' => __('Product lines'), 'title' => __('Styles we make most often'), 'text' => null]])
            <a class="xs-btn xs-btn-outline" href="{{ route('products') }}">{{ __('All products') }} <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="xs-pgrid">
            @foreach($products as $p)
                @include('web.partials.product_card', ['p' => $p])
            @endforeach
        </div>
    </div>
</section>
@endif

@if($sourcing || $quality)
<section class="xs-section">
    <div class="container">
        <div class="row g-4">
            @foreach([['sourcing', $sourcing, 'bi-buildings', 'sourcing'], ['quality', $quality, 'bi-clipboard2-check', 'quality']] as [$key, $sec, $icon, $route])
                @if($sec)
                <div class="col-lg-6">
                    <div class="xs-split-card">
                        <div class="xs-split-icon"><i class="bi {{ $icon }}"></i></div>
                        @if($k = Site::t($sec, 'kicker'))<span class="xs-kicker">{{ $k }}</span>@endif
                        <h2>{{ Site::t($sec, 'title') }}</h2>
                        <p>{{ Site::t($sec, 'description') }}</p>
                        <a class="xs-link" href="{{ route($route) }}">{{ __('Learn more') }} <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
                @endif
            @endforeach
        </div>
    </div>
</section>
@endif

@if($steps)
<section class="xs-section xs-section-navy">
    <div class="container">
        @include('web.partials.section_head', ['head' => ['data' => $processContent, 'center' => true, 'light' => true]])
        <ol class="xs-steps">
            @foreach($steps as $i => $s)
                <li>
                    <span class="xs-step-no">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3>{{ $s['title'] }}</h3>
                    <p>{{ Site::excerpt($s['text'], 120) }}</p>
                    @if($s['duration'])<small><i class="bi bi-clock"></i> {{ $s['duration'] }}</small>@endif
                </li>
            @endforeach
        </ol>
        <div class="text-center mt-4"><a class="xs-btn xs-btn-ghost-light" href="{{ route('how.to.order') }}">{{ __('How ordering works') }} <i class="bi bi-arrow-right"></i></a></div>
    </div>
</section>
@endif

@if($markets)
<section class="xs-section">
    <div class="container">
        @include('web.partials.section_head', ['head' => ['data' => $marketContent]])
        <div class="xs-markets">
            @foreach($regions as $region => $list)
                <div class="xs-region">
                    <h3><i class="bi bi-geo"></i> {{ $region }}</h3>
                    <div class="xs-chips">
                        @foreach($list as $m)<span class="xs-chip" @if($m['note']) title="{{ $m['note'] }}" @endif>{{ $m['country'] }}</span>@endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@if($certificates)
<section class="xs-section xs-section-tint">
    <div class="container">
        @include('web.partials.section_head', ['head' => ['data' => $certContent, 'center' => true]])
        <div class="xs-certs">
            @foreach($certificates as $c)
                <div class="xs-cert">
                    @if($c['logo'])<img src="{{ $c['logo'] }}" alt="{{ $c['name'] }}" loading="lazy">@else<span class="xs-cert-badge"><i class="bi bi-award"></i></span>@endif
                    <b>{{ $c['name'] }}</b>
                    @if($c['text'])<small>{{ Site::excerpt($c['text'], 70) }}</small>@endif
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection
