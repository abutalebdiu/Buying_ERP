@extends('web.layouts.master')

@section('content')
<main class="product-embed">
    <div class="embed-bar">
        <a href="{{ route('products') }}" class="embed-back">&larr; Products</a>
        <strong>{{ $product['name'] }}</strong>
        @if($product['catalog'])<a href="{{ $product['catalog'] }}" target="_blank" rel="noopener" class="embed-open">Catalog (PDF)</a>@endif
        <a href="{{ $product['company_url'] }}" target="_blank" rel="noopener" class="embed-open">Open in new tab</a>
    </div>
    <iframe src="{{ $product['company_url'] }}" title="{{ $product['name'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
</main>
@endsection
