@extends('web.layouts.master')

@section('content')
<main>
    <section class="about-hero">
        <div>
            <span class="about-kicker">{{ @$profile->kicker }}</span>
            <h1>{{ @$profile->title ?: 'Company Profile' }}</h1>
        </div>
    </section>
    <section class="about-story">
        <div class="about-copy reveal">
            {!! \App\Lib\CmsText::html(@$profile->description) !!}
            @if($catalog)
                <p><a href="{{ $catalog['url'] }}" target="_blank" rel="noopener" class="primary-btn">{{ @$profile->button_text ?: 'View Company Profile' }}</a></p>
            @endif
        </div>
        @if($profileImage)
            <div class="about-image reveal"><img src="{{ $profileImage }}" alt="{{ @$profile->title }}"></div>
        @endif
    </section>
</main>
@endsection
