@extends('web.layouts.master')

@section('content')
<main>
    <section class="about-hero">
        <div>
            <span class="about-kicker">{{ @$eventContent->kicker }}</span>
            <h1>Events</h1>
            <p>{{ @$eventContent->title }}</p>
        </div>
    </section>
    <section class="events-grid">
        @forelse($events as $event)
            <a class="event-card reveal" href="{{ route('events.show', $event['id']) }}">
                <img src="{{ $event['image'] }}" alt="{{ $event['title'] }}" loading="lazy">
                <div class="event-card-body">
                    <span class="event-meta">{{ $event['label'] }}@if($event['date']) &middot; {{ $event['date'] }}@endif</span>
                    <h3>{{ $event['title'] }}</h3>
                    @if($event['summary'])<p>{{ \Illuminate\Support\Str::limit($event['summary'], 140) }}</p>@endif
                    <span class="more">View details &rarr;</span>
                </div>
            </a>
        @empty
            <p class="products-empty">No events yet.</p>
        @endforelse
    </section>
</main>
@endsection
