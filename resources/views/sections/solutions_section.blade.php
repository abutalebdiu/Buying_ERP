@php
    $solutionSectionContent = getContent('solutions_section.content', true);
    $solutionSectionElements = getContent('solutions_section.element', false, null, true);
@endphp

<section class="section">

    <h2 class="section-title">
        {{ __(@$solutionSectionContent->data_values->title) }}
    </h2>

    <div class="solutions-grid">

        @foreach ($solutionSectionElements as $element)
        <div class="solution-card">
            <div class="solution-header">
                <h3>
                    {!! \App\Lib\CmsText::html(@$element->data_values->icon) !!}
                    {{ __(@$element->data_values->title) }}
                </h3>
            </div>
            <div class="solution-content">
                <p>{{ __(@$element->data_values->description) }}</p>
                {!! \App\Lib\CmsText::html(@$element->data_values->content) !!}
            </div>
        </div>
        @endforeach

    </div>
</section>