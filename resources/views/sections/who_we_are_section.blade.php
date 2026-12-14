@php
    $whoWeAreSectionContent = getContent('who_we_are_section.content', true);
    $whoWeAreSectionElements = getContent('who_we_are_section.element', false, null, true);
@endphp

<section class="section">
    <h2 class="section-title">
        {{ __(@$whoWeAreSectionContent->data_values->title) }}
    </h2>
    <div class="about-content">
        <div class="about-text">
            <p>{!! \App\Lib\CmsText::html(@$whoWeAreSectionContent->data_values->description) !!}</p>
        </div>
        <div class="expertise-grid">

            @foreach ($whoWeAreSectionElements as $element)
                <div class="expertise-item">
                    {!! \App\Lib\CmsText::html(@$element->data_values->icon) !!}
                    <h3>{{ __($element->data_values->title) }}</h3>
                    <p>{{ __($element->data_values->designation) }}</p>
                </div>
            @endforeach
        
        </div>
    </div>
</section>