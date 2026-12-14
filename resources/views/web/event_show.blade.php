@extends('web.layouts.master')

@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($event['summary'] ?: $event['details']), 150))
@section('meta_image', $event['image'])

@section('content')
<main>
    <section class="event-hero">
        <span class="event-meta">{{ $event['label'] }}@if($event['date']) &middot; {{ $event['date'] }}@endif</span>
        <h1>{{ $event['title'] }}</h1>
        <img class="event-cover" src="{{ $event['image'] }}" alt="{{ $event['title'] }}">
    </section>

    <section class="event-body">
        @if($event['summary'])<p class="event-summary">{!! nl2br(e($event['summary'])) !!}</p>@endif
        @if(trim(strip_tags((string) $event['details'])) !== '')<div class="event-rich">{!! \App\Lib\CmsText::html($event['details']) !!}</div>@endif
    </section>

    @if($event['gallery'])
        <section class="event-gallery">
            <h2>Photo Gallery</h2>
            <div class="gallery-grid">
                @foreach($event['gallery'] as $photo)
                    <button type="button" data-lightbox="{{ $photo }}" aria-label="Open photo {{ $loop->iteration }}"><img src="{{ $photo }}" alt="{{ $event['title'] }} photo {{ $loop->iteration }}" loading="lazy"></button>
                @endforeach
            </div>
        </section>
    @endif

    <div class="event-actions">
        @if($event['extra_url'])<a href="{{ $event['extra_url'] }}" class="primary-btn" @if(str_starts_with($event['extra_url'], 'http') && !str_starts_with($event['extra_url'], url('/'))) target="_blank" rel="noopener" @endif>{{ $event['extra_text'] }}</a>@endif
        <a href="{{ route('events') }}" class="secondary-btn">&larr; All events</a>
    </div>

    @if(count($others))
        <section class="event-others">
            <h2>More events</h2>
            <div class="events-grid">
                @foreach($others as $other)
                    <a class="event-card" href="{{ route('events.show', $other['id']) }}">
                        <img src="{{ $other['image'] }}" alt="{{ $other['title'] }}" loading="lazy">
                        <div class="event-card-body">
                            <span class="event-meta">{{ $other['label'] }}@if($other['date']) &middot; {{ $other['date'] }}@endif</span>
                            <h3>{{ $other['title'] }}</h3>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</main>

@if($event['gallery'])
<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Photo viewer">
    <button type="button" class="lb-close" aria-label="Close">&times;</button>
    <button type="button" class="lb-prev" aria-label="Previous">&#8249;</button>
    <img src="" alt="">
    <button type="button" class="lb-next" aria-label="Next">&#8250;</button>
    <div class="lb-count"></div>
</div>
@push('scripts')
<script>
(function () {
    var box = document.getElementById('lightbox');
    var img = box.querySelector('img');
    var count = box.querySelector('.lb-count');
    var photos = Array.prototype.map.call(document.querySelectorAll('[data-lightbox]'), function (b) { return b.getAttribute('data-lightbox'); });
    var index = 0;
    function show(i) {
        index = (i + photos.length) % photos.length;
        img.src = photos[index];
        count.textContent = (index + 1) + ' / ' + photos.length;
        box.classList.add('open');
    }
    function hide() { box.classList.remove('open'); img.src = ''; }
    document.querySelectorAll('[data-lightbox]').forEach(function (b, i) { b.addEventListener('click', function () { show(i); }); });
    box.querySelector('.lb-close').addEventListener('click', hide);
    box.querySelector('.lb-prev').addEventListener('click', function () { show(index - 1); });
    box.querySelector('.lb-next').addEventListener('click', function () { show(index + 1); });
    box.addEventListener('click', function (e) { if (e.target === box) hide(); });
    document.addEventListener('keydown', function (e) {
        if (!box.classList.contains('open')) return;
        if (e.key === 'Escape') hide();
        if (e.key === 'ArrowLeft') show(index - 1);
        if (e.key === 'ArrowRight') show(index + 1);
    });
})();
</script>
@endpush
@endif
@endsection
