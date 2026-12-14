 @php
    $trustedBrandsContent = getContent('trusted_brands_section.content', true);
    $trustedBrandsElements = getContent('trusted_brands_section.element', false, null, true);
 @endphp
 
 <section class="brands">
    <div class="section">
        <h2 class="section-title">{{ __(@$trustedBrandsContent->data_values->title) }}</h2>
        <div class="brand-logos">

            @foreach ($trustedBrandsElements as $element)
            <div class="brand-item">
                <a href="{{ $element->data_values->url ?? '#' }}" target="_blank" rel="noopener noreferrer" class="text-decoration-none">
                    <img src="{{ getImage('assets/images/frontend/trusted_brands_section/' . $element->data_values->logo) }}" alt="Innovation">
                    <div class="brand-name">{{ __($element->data_values->name) }}</div>
                </a>
            </div>
            @endforeach
        </div>
    </div>
</section>