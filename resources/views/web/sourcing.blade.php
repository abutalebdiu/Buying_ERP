@extends('web.layouts.master')
@php use App\Lib\Site; $img = Site::image('sourcing_section', @$section->image); @endphp

@section('content')
@include('web.partials.page_hero', ['head' => ['kicker' => Site::t($section, 'kicker'), 'title' => Site::t($section, 'title') ?: __('Sourcing & Factories'), 'crumb' => __('Sourcing')]])

<section class="xs-section">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                @foreach(Site::paragraphs($section, 'description') as $para)<p class="xs-lead">{{ $para }}</p>@endforeach
            </div>
            <div class="col-lg-6">
                @if($img)
                    <img class="xs-photo" src="{{ $img }}" alt="{{ Site::t($section, 'title') }}">
                @else
                    <div class="xs-art"><i class="bi bi-buildings"></i></div>
                @endif
            </div>
        </div>
    </div>
</section>

@if($points)
<section class="xs-section xs-section-tint">
    <div class="container">
        <div class="xs-points">
            @foreach($points as $p)
                <div class="xs-point">
                    @if($p['value'])<b class="xs-point-value">{{ $p['value'] }}</b>@endif
                    <h3>{{ $p['title'] }}</h3>
                    @if($p['text'])<p>{{ $p['text'] }}</p>@endif
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@if($categories->isNotEmpty())
<section class="xs-section">
    <div class="container">
        @include('web.partials.section_head', ['head' => ['kicker' => __('Capabilities'), 'title' => __('Product groups our factories make'), 'text' => null]])
        <div class="xs-chips xs-chips-lg">
            @foreach($categories as $c)<a class="xs-chip" href="{{ route('products', ['category' => $c['id']]) }}">{{ $c['name'] }}</a>@endforeach
        </div>
    </div>
</section>
@endif
@endsection
