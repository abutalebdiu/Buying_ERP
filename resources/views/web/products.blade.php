@extends('web.layouts.master')
@php use App\Lib\Site; $roots = $categories->where('depth', 0); @endphp

@section('content')
@include('web.partials.page_hero', ['head' => [
    'kicker' => Site::t($productContent, 'kicker'),
    'title' => $seoCategory['name'] ?? (Site::t($productContent, 'title') ?: __('Products')),
    'text' => $seoCategory ? ($seoCategory['text'] ?: Site::t($productContent, 'description')) : Site::t($productContent, 'description'),
    'trail' => $seoCategory ? [[__('Products'), route('products')]] : [],
]])

<section class="xs-section pt-4">
    <div class="container">
        <div class="xs-filter">
            <div class="xs-filter-tabs" role="tablist">
                <a href="{{ route('products', array_filter(['q' => $search])) }}" @class(['active' => !$active])>{{ __('All') }}</a>
                @foreach($roots as $c)
                    <a href="{{ route('products', array_filter(['category' => $c['id'], 'q' => $search])) }}" @class(['active' => $active === $c['id']])>{{ $c['name'] }}</a>
                @endforeach
            </div>
            <form class="xs-search" action="{{ route('products') }}" method="GET" role="search">
                @if($active)<input type="hidden" name="category" value="{{ $active }}">@endif
                <i class="bi bi-search"></i>
                <input type="search" name="q" value="{{ $search }}" maxlength="80" placeholder="{{ __('Search styles, fabrics…') }}" aria-label="{{ __('Search products') }}">
            </form>
        </div>

        @if($products->isNotEmpty())
            <div class="xs-pgrid">
                @foreach($products as $p)
                    @include('web.partials.product_card', ['p' => $p])
                @endforeach
            </div>
        @else
            <div class="xs-empty">
                <i class="bi bi-search"></i>
                <h3>{{ __('No styles match yet') }}</h3>
                <p>{{ __('We make many styles that are not listed here. Tell us what you need and we will find the right factory.') }}</p>
                <a class="xs-btn xs-btn-accent" href="{{ route('inquiry') }}">{{ __('Send an Inquiry') }}</a>
            </div>
        @endif
    </div>
</section>
@endsection
