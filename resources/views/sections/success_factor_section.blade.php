@php
    $successFactorContent = getContent('success_factor_section.content', true);
    $successFactorElements = getContent('success_factor_section.element', false, null, true);
@endphp

<section class="section success-factor">
    <div class="container">
        <h2 class="section-title">{{ __(@$successFactorContent->data_values->title) }}</h2>
        <p class="section-subtitle">
            {!! \App\Lib\CmsText::html(__(@$successFactorContent->data_values->description)) !!}
        </p>

        <div class="factor-grid">

            @foreach ($successFactorElements as $element)
            <div class="factor-item">
                <div class="factor-icon">
                    <img src="{{ getImage('assets/images/frontend/success_factor_section/' . $element->data_values->icon) }}" alt="Innovation">
                </div>
                <h3>{{ __($element->data_values->title) }}</h3>
                <p>{{ __($element->data_values->designation) }}</p>
            </div>
            @endforeach
            
        </div>
    </div>
</section>