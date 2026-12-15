@extends('web.layouts.master')
@php use App\Lib\Site; @endphp
@section('meta_description', $product['meta_description'] ?: Site::excerpt($product['description'], 160))
@if($product['image'])
    @section('meta_image', $product['image'])
@endif

@section('content')
@include('web.partials.page_hero', ['head' => [
    'title' => $product['name'],
    'kicker' => $product['category'] ?: null,
    'trail' => [[__('Products'), route('products')]],
]])

<section class="xs-section pt-5">
    <div class="container">
        <div class="row g-5 align-items-start">
            <div class="col-lg-6">
                <div class="xs-show-img">
                    @if($product['image'])
                        <img src="{{ $product['image'] }}" alt="{{ $product['name'] }}">
                    @else
                        <div class="xs-illus xs-illus-lg">@include('web.partials.garment', ['icon' => $product['icon']])</div>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <p class="xs-lead">{{ $product['description'] }}</p>
                <dl class="xs-specs">
                    @if($product['fabrics'])<div><dt><i class="bi bi-layers"></i> {{ __('Fabrics') }}</dt><dd>{{ $product['fabrics'] }}</dd></div>@endif
                    @if($product['sizes'])<div><dt><i class="bi bi-rulers"></i> {{ __('Sizes') }}</dt><dd>{{ $product['sizes'] }}</dd></div>@endif
                    @if($product['moq'])<div><dt><i class="bi bi-box-seam"></i> {{ __('Minimum order') }}</dt><dd>{{ $product['moq'] }}</dd></div>@endif
                    @if($product['lead_time'])<div><dt><i class="bi bi-calendar-check"></i> {{ __('Lead time') }}</dt><dd>{{ $product['lead_time'] }}</dd></div>@endif
                </dl>
                @if($product['features'])
                    <ul class="xs-ticks">
                        @foreach($product['features'] as $f)<li>{{ $f }}</li>@endforeach
                    </ul>
                @endif
                <div class="xs-hero-actions">
                    <a class="xs-btn xs-btn-accent xs-btn-lg" href="{{ route('inquiry', ['product' => $product['id']]) }}"><i class="bi bi-send"></i> {{ __('Ask for a price') }}</a>
                    @if($wa = Site::whatsapp('Hello, I am interested in ' . $product['name_en']))
                        <a class="xs-btn xs-btn-outline xs-btn-lg" href="{{ $wa }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

@if($related->isNotEmpty())
<section class="xs-section xs-section-tint">
    <div class="container">
        @include('web.partials.section_head', ['head' => ['kicker' => __('More styles'), 'title' => __('You may also need'), 'text' => null]])
        <div class="xs-pgrid">
            @foreach($related as $p)
                @include('web.partials.product_card', ['p' => $p])
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection
