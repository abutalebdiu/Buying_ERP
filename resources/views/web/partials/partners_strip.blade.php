{{-- Scrolling technology-partner logos, shown at the bottom of every public page. --}}
@if(!empty($stripPartners) && !request()->routeIs('partners'))
<section class="partners-strip">
    <div class="partners-head">
        <span class="section-label">{{ @$stripContent->label }}</span>
        <h2>{{ @$stripContent->title }}</h2>
    </div>
    <div class="marquee" style="--marquee-time: {{ max(24, count($stripPartners) * 4) }}s">
        <div class="marquee-track">
            @foreach([false, true] as $copy)
                <div class="marquee-group" @if($copy) aria-hidden="true" @endif>
                    @foreach($stripPartners as $partner)
                        @include('web.partials.partners_logo', ['partner' => $partner])
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
    <p class="partners-more"><a href="{{ route('partners') }}" class="secondary-btn">{{ @$stripContent->button_text ?: 'View all partners' }}</a></p>
</section>
@endif
