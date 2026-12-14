@extends('web.layouts.master')

@section('content')
<main>
    <section class="products-page-hero">
        <span class="about-kicker">{{ @$faqContent->kicker ?: 'FAQ' }}</span>
        <h1>{{ @$faqContent->title ?: 'Frequently asked questions' }}</h1>
        @if(@$faqContent->description)<p>{{ $faqContent->description }}</p>@endif
    </section>

    <section class="dna-section">
        <div class="dna-container faq-list">
            {{-- <details> keeps every answer in the page, so it is readable without scripts. --}}
            @foreach($faqs as $faq)
                <details class="faq-item" @if($loop->first) open @endif>
                    <summary><h2>{{ $faq['question'] }}</h2></summary>
                    <p>{!! nl2br(e($faq['answer'])) !!}</p>
                </details>
            @endforeach
            <p class="faq-more">Did not find your answer? <a href="{{ route('contact') }}">Ask our team</a>.</p>
        </div>
    </section>
</main>
@endsection
