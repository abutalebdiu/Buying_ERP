{{-- Top banner block for pages built under Website → Pages. --}}
@php $hero = \App\Lib\Site::content('hero_section'); @endphp
@if($hero)
<section class="xs-hero xs-hero-compact">
    <div class="container xs-hero-in">
        <div class="xs-hero-copy">
            @if($k = \App\Lib\Site::t($hero, 'kicker'))<span class="xs-pill">{{ $k }}</span>@endif
            <h1>{{ \App\Lib\Site::t($hero, 'title') }} <span class="xs-accent">{{ \App\Lib\Site::t($hero, 'highlight') }}</span></h1>
            <p class="xs-hero-text">{{ \App\Lib\Site::t($hero, 'description') }}</p>
            <a class="xs-btn xs-btn-accent xs-btn-lg" href="{{ route('inquiry') }}"><i class="bi bi-send"></i> {{ __('Send an Inquiry') }}</a>
        </div>
    </div>
</section>
@endif
