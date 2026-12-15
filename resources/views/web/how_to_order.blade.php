@extends('web.layouts.master')
@php use App\Lib\Site; @endphp

@section('content')
@include('web.partials.page_hero', ['head' => ['kicker' => Site::t($processContent, 'kicker'), 'title' => Site::t($processContent, 'title') ?: __('How to Order'), 'text' => Site::t($processContent, 'description'), 'crumb' => __('How to Order')]])

<section class="xs-section">
    <div class="container">
        @if($steps)
            <ol class="xs-timeline">
                @foreach($steps as $i => $s)
                    <li>
                        <span class="xs-step-no">{{ $i + 1 }}</span>
                        <div class="xs-timeline-body">
                            <h3>{{ $s['title'] }} @if($s['duration'])<small><i class="bi bi-clock"></i> {{ $s['duration'] }}</small>@endif</h3>
                            <p>{{ $s['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
        <div class="xs-note">
            <i class="bi bi-info-circle"></i>
            <div>
                <b>{{ __('What to send with your first inquiry') }}</b>
                <p>{{ __('A sketch or tech pack, fabric and weight, size range, quantity per style and colour, target price and the date the goods must leave Bangladesh.') }}</p>
            </div>
            <a class="xs-btn xs-btn-accent" href="{{ route('inquiry') }}">{{ __('Send an Inquiry') }}</a>
        </div>
    </div>
</section>

@if($faqs)
<section class="xs-section xs-section-tint">
    <div class="container xs-narrow">
        @include('web.partials.section_head', ['head' => ['kicker' => __('FAQ'), 'title' => __('Questions buyers ask'), 'text' => null, 'center' => true]])
        @include('web.partials.faq_list', ['faqs' => $faqs])
        <div class="text-center mt-3"><a class="xs-link" href="{{ route('faq') }}">{{ __('All questions') }} <i class="bi bi-arrow-right"></i></a></div>
    </div>
</section>
@endif
@endsection
