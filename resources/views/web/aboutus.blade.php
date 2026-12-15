@extends('web.layouts.master')
@php use App\Lib\Site; $img = Site::image('about_section', @$about->image); @endphp

@section('content')
@include('web.partials.page_hero', ['head' => ['kicker' => Site::t($about, 'kicker'), 'title' => Site::t($about, 'title') ?: __('About Us'), 'crumb' => __('About')]])

<section class="xs-section">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                @foreach(Site::paragraphs($about, 'description') as $para)<p class="xs-lead">{{ $para }}</p>@endforeach
                @if(@$about->founded)<p class="xs-muted"><i class="bi bi-calendar3"></i> {{ __('Working with buyers since') }} {{ $about->founded }}</p>@endif
            </div>
            <div class="col-lg-5">
                @if($img)<img class="xs-photo" src="{{ $img }}" alt="{{ Site::name() }}">@else<div class="xs-art"><i class="bi bi-globe-americas"></i></div>@endif
            </div>
        </div>
    </div>
</section>

@if(Site::t($about, 'mission') || Site::t($about, 'vision'))
<section class="xs-section xs-section-tint">
    <div class="container">
        <div class="row g-4">
            @foreach([['mission', __('Our mission'), 'bi-bullseye'], ['vision', __('Our vision'), 'bi-eye']] as [$field, $label, $icon])
                @if($t = Site::t($about, $field))
                    <div class="col-md-6"><div class="xs-split-card"><div class="xs-split-icon"><i class="bi {{ $icon }}"></i></div><h2>{{ $label }}</h2><p>{{ $t }}</p></div></div>
                @endif
            @endforeach
        </div>
    </div>
</section>
@endif

@if($stats->isNotEmpty())
<section class="xs-stats xs-stats-flat">
    <div class="container"><div class="xs-stats-grid">
        @foreach($stats as $s)<div class="xs-stat"><b>{{ $s['value'] }}</b><span>{{ $s['label'] }}</span></div>@endforeach
    </div></div>
</section>
@endif

@if($certificates || $markets)
<section class="xs-section">
    <div class="container">
        <div class="row g-5">
            @if($markets)
                <div class="col-lg-6">
                    @include('web.partials.section_head', ['head' => ['kicker' => __('Markets'), 'title' => __('Where our goods go'), 'text' => null]])
                    <div class="xs-chips">@foreach($markets as $m)<span class="xs-chip">{{ $m['country'] }}</span>@endforeach</div>
                </div>
            @endif
            @if($certificates)
                <div class="col-lg-6">
                    @include('web.partials.section_head', ['head' => ['kicker' => __('Compliance'), 'title' => __('Standards our factories meet'), 'text' => null]])
                    <div class="xs-chips">@foreach($certificates as $c)<span class="xs-chip"><i class="bi bi-award"></i> {{ $c['name'] }}</span>@endforeach</div>
                </div>
            @endif
        </div>
    </div>
</section>
@endif
@endsection
