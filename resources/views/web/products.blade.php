@extends('web.layouts.master')

@section('meta_description', \Illuminate\Support\Str::limit(strip_tags(@$productContent->page_description ?: 'CAD/CAM, cutting, printing and automation machinery for apparel and textile factories in Bangladesh.'), 150))

@section('content')
@php
    $filterQuery = fn (array $over) => array_filter(array_merge(['category' => $activeCategory, 'origin' => $activeOrigin, 'q' => $search], $over));
    $activeCategoryTitle = $activeCategory ? collect($filterRows)->pluck('items')->flatten(1)->firstWhere('id', $activeCategory)['title'] ?? null : null;
@endphp
<main>
    <section class="page-hero">
        <div class="fabric-layer" data-fabric aria-hidden="true"></div>
        <div class="page-hero-inner">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span>
                @if($activeCategoryTitle)
                    <a href="{{ route('products') }}">Products</a><span aria-hidden="true">/</span><span aria-current="page">{{ $activeCategoryTitle }}</span>
                @else
                    <span aria-current="page">Products</span>
                @endif
            </nav>
            <span class="eyebrow eyebrow-light">{{ @$productContent->page_kicker ?: 'Products & Solutions' }}</span>
            <h1>{{ $activeCategoryTitle ?: (@$productContent->page_title ?: 'Our Products') }}</h1>
            @if(@$productContent->page_description)<p>{{ $productContent->page_description }}</p>@endif
        </div>
    </section>

    <section class="catalog-toolbar" aria-label="Filter products">
        <div class="dna-container">
            <form class="catalog-search" action="{{ route('products') }}" method="get" role="search">
                @if($activeCategory)<input type="hidden" name="category" value="{{ $activeCategory }}">@endif
                @if($activeOrigin)<input type="hidden" name="origin" value="{{ $activeOrigin }}">@endif
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" value="{{ $search }}" placeholder="Search by machine, brand or process…" aria-label="Search products">
                <button type="submit" class="btn-dna btn-primary btn-sm">Search</button>
            </form>

            @if($hasCategories || count($origins))
                <div class="chip-rows">
                    @foreach($filterRows as $row)
                        <div class="chip-row {{ $loop->first ? '' : 'is-sub' }}" role="group" aria-label="{{ $loop->first ? 'Category' : 'Sub-category' }}">
                            @if($loop->first)
                                <a href="{{ route('products', $filterQuery(['category' => null])) }}" class="chip-filter {{ !$activeCategory ? 'is-active' : '' }}">All</a>
                            @else
                                <span class="chip-row-label" aria-hidden="true">&#8627;</span>
                            @endif
                            @foreach($row['items'] as $item)
                                <a href="{{ route('products', $filterQuery(['category' => $item['id']])) }}" class="chip-filter {{ in_array($item['id'], $trail, true) ? 'is-active' : '' }}">{{ $item['title'] }}</a>
                            @endforeach
                        </div>
                    @endforeach
                    @if(count($origins))
                        <div class="chip-row" role="group" aria-label="Origin">
                            <span class="chip-row-label">Origin</span>
                            <a href="{{ route('products', $filterQuery(['origin' => null])) }}" class="chip-filter {{ !$activeOrigin ? 'is-active' : '' }}">Any</a>
                            @foreach($origins as $origin)
                                <a href="{{ route('products', $filterQuery(['origin' => $origin->id])) }}" class="chip-filter {{ $activeOrigin == $origin->id ? 'is-active' : '' }}">{{ @$origin->data_values->title }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            <p class="catalog-count" role="status">
                <strong>{{ count($products) }}</strong> {{ \Illuminate\Support\Str::plural('product', count($products)) }}
                @if($search) for “{{ $search }}”@endif
                @if($activeCategory || $activeOrigin || $search)
                    · <a href="{{ route('products') }}">Clear filters</a>
                @endif
            </p>
        </div>
    </section>

    <section class="dna-section dna-soft catalog-grid-section">
        <div class="dna-container">
            <div class="catalog-grid">
                @forelse($products as $product)
                    <article class="pcard" data-reveal>
                        <a href="{{ $product['url'] }}" class="pcard-media" tabindex="-1" aria-hidden="true">
                            <img src="{{ $product['image'] }}" alt="" loading="lazy" decoding="async">
                            @if($product['origin_name'])<span class="pcard-origin">{{ $product['origin_name'] }}</span>@endif
                        </a>
                        <div class="pcard-body">
                            <div class="pcard-tags">
                                @foreach($product['category_names'] as $name)<span class="chip">{{ $name }}</span>@endforeach
                                <span class="chip chip-muted">{{ $product['category'] }}</span>
                            </div>
                            <h2><a href="{{ $product['url'] }}">{{ $product['name'] }}</a></h2>
                            <p>{{ \Illuminate\Support\Str::limit($product['description'], 140) }}</p>
                            <div class="pcard-actions">
                                <a href="{{ $product['url'] }}" class="arrow-link">{{ $product['link_text'] }}</a>
                                @if($product['catalog'])
                                    <a href="{{ $product['catalog'] }}" target="_blank" rel="noopener" class="pcard-pdf" aria-label="Download {{ $product['name'] }} catalog (PDF)">PDF</a>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="empty-state">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                        <h2>No products match this selection</h2>
                        <p>Try a different category or search term — or tell us what you need and we will source it.</p>
                        <div class="btn-row">
                            <a href="{{ route('products') }}" class="btn-dna btn-outline">Show all products</a>
                            <a href="{{ route('contact') }}" class="btn-dna btn-primary">Ask our team</a>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </section>
</main>
@endsection
