{{-- Contact block for pages built under Website → Pages. --}}
@php $site = \App\Lib\Site::settings(); @endphp
<section class="xs-section">
    <div class="container">
        <div class="xs-note">
            <i class="bi bi-chat-dots"></i>
            <div><b>{{ __('Talk to us') }}</b><p>{{ @$site->phone }} @if(@$site->email) · {{ $site->email }} @endif</p></div>
            <a class="xs-btn xs-btn-accent" href="{{ route('contact') }}">{{ __('Contact') }}</a>
        </div>
    </div>
</section>
