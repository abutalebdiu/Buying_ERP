@php
    $heroSection = getContent('hero_section.content', true);
@endphp

@if ($heroSection)
<section class="hero" 
    style="background: linear-gradient(135deg, rgba(26, 58, 143, 0.9) 0%, rgba(42, 79, 184, 0.9) 100%), url('{{ getImage('assets/images/frontend/hero_section/' . @$heroSection->data_values->image) }}'); 
           background-size: cover; 
           background-position: center;">
    <div class="hero-content">
        @if(@$heroSection->data_values->anniversary_title)
            <div class="anniversary-badge">{{ @$heroSection->data_values->anniversary_title }}</div>
        @endif

        @if(@$heroSection->data_values->title)
            <h1>{{ @$heroSection->data_values->title }}</h1>
        @endif

        @if(@$heroSection->data_values->description)
            <p class="hero-subtitle">
                {{ @$heroSection->data_values->description }}
            </p>
        @endif

        <button class="cta-button" onclick="scrollToContact()">
            <i class="fas fa-handshake"></i> {{ __('Partner with Us') }}
        </button>
    </div>
</section>
@endif
