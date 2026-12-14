@extends('web.layouts.master')

@section('meta_description', \Illuminate\Support\Str::limit($product['description'], 150))
@section('meta_image', $product['image'])

@php
    $normalise = fn ($text) => preg_replace('/\s+/', ' ', trim(strip_tags((string) $text)));
    // Several products had their description pasted into "features" as well; listing it twice reads as a bug.
    $showFeatures = $product['features'] && $normalise(implode(' ', $product['features'])) !== $normalise($product['description']);
    $whatsapp = $contactTabs['whatsapp'] ?? null;
    $primaryCategory = $product['category_ids'][0] ?? null;
@endphp

@section('content')
<main>
    <section class="pd">
        <div class="dna-container">
            <nav class="breadcrumb breadcrumb-dark" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span>
                <a href="{{ route('products') }}">Products</a><span aria-hidden="true">/</span>
                @if($primaryCategory && $product['category_names'])
                    <a href="{{ route('products', ['category' => $primaryCategory]) }}">{{ $product['category_names'][0] }}</a><span aria-hidden="true">/</span>
                @endif
                <span aria-current="page">{{ $product['name'] }}</span>
            </nav>

            <div class="pd-grid">
                <div class="pd-media" data-reveal="left">
                    <button type="button" class="pd-image" data-zoom="{{ $product['image'] }}" aria-label="Enlarge image of {{ $product['name'] }}" data-tilt>
                        <img src="{{ $product['image'] }}" alt="{{ $product['name'] }}" decoding="async">
                        <span class="pd-zoom-hint" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M11 8v6M8 11h6"/></svg>
                        </span>
                    </button>
                    <dl class="pd-facts">
                        @if($product['category_names'])
                            <div><dt>Brand / range</dt><dd>{{ implode(', ', $product['category_names']) }}</dd></div>
                        @endif
                        <div><dt>Type</dt><dd>{{ $product['category'] }}</dd></div>
                        @if($product['origin_name'])
                            <div><dt>Origin</dt><dd>{{ $product['origin_name'] }}</dd></div>
                        @endif
                    </dl>
                </div>

                <div class="pd-copy" data-reveal>
                    <span class="eyebrow">{{ $product['category_names'][0] ?? $product['category'] }}</span>
                    <h1>{{ $product['name'] }}</h1>
                    <div class="pd-desc">{!! nl2br(e($product['description'])) !!}</div>

                    @if($showFeatures)
                        <h2 class="pd-subhead">Key features</h2>
                        <ul class="check-list">
                            @foreach($product['features'] as $feature)<li>{{ $feature }}</li>@endforeach
                        </ul>
                    @endif

                    @if(!empty($embedBlocked))
                        <p class="embed-note">The manufacturer's website cannot be displayed inside this page — use “Visit manufacturer site” to open it in a new tab.</p>
                    @endif

                    <div class="pd-actions">
                        <a href="#quote" class="btn-dna btn-primary">Request a quotation</a>
                        @if($whatsapp)
                            <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn-dna btn-whatsapp">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2C6.5 2 2 6.2 2 11.5c0 1.9.6 3.6 1.6 5.1L2 22l5.6-1.5c1.3.7 2.8 1 4.4 1 5.5 0 10-4.2 10-9.5S17.5 2 12 2z"/></svg>
                                WhatsApp
                            </a>
                        @endif
                        @if($product['catalog'])
                            <a href="{{ $product['catalog'] }}" target="_blank" rel="noopener" class="btn-dna btn-outline">Catalog (PDF)</a>
                        @endif
                        @if($product['company_url'])
                            <a href="{{ $product['company_url'] }}" target="_blank" rel="noopener" class="btn-dna btn-outline">Visit manufacturer site &nearr;</a>
                        @endif
                    </div>

                    <ul class="pd-assurance">
                        <li><strong>Installation</strong><span>On-site setup by our engineers</span></li>
                        <li><strong>Training</strong><span>Operator &amp; CAD/CAM training</span></li>
                        <li><strong>After-sales</strong><span>Local parts &amp; service in Bangladesh</span></li>
                    </ul>
                </div>
            </div>

            @if($product['details'])
                <article class="pd-rich" data-reveal>
                    <h2 class="pd-subhead">Specifications &amp; details</h2>
                    <div class="product-rich">{!! \App\Lib\CmsText::html($product['details']) !!}</div>
                </article>
            @endif
        </div>
    </section>

    @include('web.partials.quote_form')

    @if(count($related))
        <section class="dna-section dna-soft">
            <div class="dna-container">
                <div class="section-head section-head-split" data-reveal>
                    <div>
                        <span class="eyebrow">Keep exploring</span>
                        <h2 class="h2">Related products</h2>
                    </div>
                    <a href="{{ route('products') }}" class="btn-dna btn-outline">All products</a>
                </div>
                <div class="catalog-grid">
                    @foreach($related as $item)
                        <article class="pcard" data-reveal>
                            <a href="{{ $item['url'] }}" class="pcard-media" tabindex="-1" aria-hidden="true">
                                <img src="{{ $item['image'] }}" alt="" loading="lazy" decoding="async">
                            </a>
                            <div class="pcard-body">
                                <div class="pcard-tags"><span class="chip">{{ $item['category_names'][0] ?? $item['category'] }}</span></div>
                                <h3><a href="{{ $item['url'] }}">{{ $item['name'] }}</a></h3>
                                <p>{{ \Illuminate\Support\Str::limit($item['description'], 110) }}</p>
                                <div class="pcard-actions"><a href="{{ $item['url'] }}" class="arrow-link">{{ $item['link_text'] }}</a></div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</main>

<div class="zoom-viewer" data-zoom-viewer hidden>
    <button type="button" class="zoom-close" data-zoom-close aria-label="Close image">&times;</button>
    <img src="" alt="{{ $product['name'] }}">
</div>
@endsection

{{-- The floating enquiry tab scrolls to the form on this page. --}}
@php $contactTabs['contact'] = '#quote'; @endphp
