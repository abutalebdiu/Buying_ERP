@extends('web.layouts.master')

@section('content')
<main>
    <section class="about-hero">
        <div>
            <span class="about-kicker">{{ @$partnersContent->label }}</span>
            <h1>{{ @$partnersContent->title ?: 'Our Technology Partners and Solutions' }}</h1>
            <p>{{ @$partnersContent->description }}</p>
        </div>
    </section>
    <section class="partners-grid">
        @forelse($partners as $partner)
            <article class="partner-card reveal">
                @include('web.partials.partners_logo', ['partner' => $partner])
                <h3>{{ $partner['name'] }}</h3>
                @if($partner['tagline'])<p>{{ $partner['tagline'] }}</p>@endif
            </article>
        @empty
            <p class="products-empty">No partners have been added yet.</p>
        @endforelse
    </section>
</main>
@endsection
