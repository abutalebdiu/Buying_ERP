@extends('web.layouts.master')

@section('content')
<main>
    @if($about)
    @php
        $aboutImagePath = @$about->image ? 'assets/images/frontend/about_section/' . $about->image : null;
        $aboutImage = $aboutImagePath && is_file(public_path($aboutImagePath)) ? asset($aboutImagePath) : asset('assets/web/images/automation-software.jpg');
    @endphp
    <section class="about-hero">
        <div>
            <span class="about-kicker">{{ @$about->kicker }}</span>
            <h1>{{ @$about->hero_title }}</h1>
            <p>{{ @$about->hero_description }}</p>
        </div>
    </section>
    <section class="about-story">
        <div class="about-copy reveal">
            <span class="section-label">{{ @$about->label }}</span>
            <h2>{{ @$about->title }}</h2>
            {!! \App\Lib\CmsText::html(@$about->description) !!}
        </div>
        <div class="about-image reveal"><img src="{{ $aboutImage }}" alt="{{ @$about->title }}"></div>
    </section>
    @endif
    @if(count($solutions))
    <section class="about-solutions">
        @foreach($solutions as $solution)
            <article class="reveal">
                <span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <h3>{{ $solution['title'] }}</h3>
                <p>{{ $solution['text'] }}</p>
            </article>
        @endforeach
    </section>
    @endif
    @if($mission || $vision)
    <section class="mission-vision">
        @if($mission)
        <div class="reveal">
            <span class="section-label">{{ @$mission->label }}</span>
            <h2>{{ @$mission->title }}</h2>
            <p>{{ \App\Lib\CmsText::plain(@$mission->description) }}</p>
        </div>
        @endif
        @if($vision)
        <div class="reveal">
            <span class="section-label">{{ @$vision->label }}</span>
            <h2>{{ @$vision->title }}</h2>
            <p>{{ \App\Lib\CmsText::plain(@$vision->description) }}</p>
        </div>
        @endif
    </section>
    @endif
    @if($valueContent)
    <section class="values-section">
        <div class="values-heading reveal">
            <span class="section-label">{{ @$valueContent->label }}</span>
            <h2>{{ @$valueContent->title }}</h2>
        </div>
        <div class="values-grid">
            @foreach($values as $value)
                <div class="reveal"><h3>{{ $value['title'] }}</h3><p>{{ $value['text'] }}</p></div>
            @endforeach
        </div>
    </section>
    @endif
</main>
@endsection
