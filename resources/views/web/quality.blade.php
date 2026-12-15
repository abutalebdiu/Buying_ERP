@extends('web.layouts.master')
@php use App\Lib\Site; $img = Site::image('quality_section', @$section->image); @endphp

@section('content')
@include('web.partials.page_hero', ['head' => ['kicker' => Site::t($section, 'kicker'), 'title' => Site::t($section, 'title') ?: __('Quality & Compliance'), 'crumb' => __('Quality')]])

<section class="xs-section">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6 order-lg-2">
                @foreach(Site::paragraphs($section, 'description') as $para)<p class="xs-lead">{{ $para }}</p>@endforeach
            </div>
            <div class="col-lg-6">
                @if($img)
                    <img class="xs-photo" src="{{ $img }}" alt="{{ Site::t($section, 'title') }}">
                @else
                    <div class="xs-art"><i class="bi bi-clipboard2-check"></i></div>
                @endif
            </div>
        </div>
    </div>
</section>

@if($points)
<section class="xs-section xs-section-tint">
    <div class="container">
        @include('web.partials.section_head', ['head' => ['kicker' => __('How we check'), 'title' => __('Quality at every stage'), 'text' => null]])
        <div class="xs-points">
            @foreach($points as $i => $p)
                <div class="xs-point">
                    <span class="xs-step-no">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3>{{ $p['title'] }}</h3>
                    @if($p['value'])<p class="xs-point-tag">{{ $p['value'] }}</p>@endif
                    @if($p['text'])<p>{{ $p['text'] }}</p>@endif
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@if($certificates)
<section class="xs-section">
    <div class="container">
        @include('web.partials.section_head', ['head' => ['data' => $certContent, 'center' => true]])
        <div class="xs-certs xs-certs-wide">
            @foreach($certificates as $c)
                <div class="xs-cert">
                    @if($c['logo'])<img src="{{ $c['logo'] }}" alt="{{ $c['name'] }}" loading="lazy">@else<span class="xs-cert-badge"><i class="bi bi-award"></i></span>@endif
                    <b>{{ $c['name'] }}</b>
                    @if($c['text'])<small>{{ $c['text'] }}</small>@endif
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection
