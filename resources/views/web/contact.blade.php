@extends('web.layouts.master')
@php use App\Lib\Site; $site = Site::settings(); $map = trim((string) (@$contactContent->map_address ?: @$site->head_office)); @endphp

@section('content')
@include('web.partials.page_hero', ['head' => ['kicker' => Site::t($contactContent, 'kicker'), 'title' => Site::t($contactContent, 'title') ?: __('Contact'), 'text' => Site::t($contactContent, 'description'), 'crumb' => __('Contact')]])

<section class="xs-section">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="xs-contact-cards">
                    @if($a = Site::t($site, 'head_office'))
                        <div class="xs-contact-card"><i class="bi bi-geo-alt"></i><div><b>{{ __('Office') }}</b><p>{!! nl2br(e($a)) !!}</p></div></div>
                    @endif
                    @if($a2 = Site::t($site, 'secondary_office'))
                        <div class="xs-contact-card"><i class="bi bi-building"></i><div><b>{{ __('Second office') }}</b><p>{!! nl2br(e($a2)) !!}</p></div></div>
                    @endif
                    @if(@$site->phone)
                        <a class="xs-contact-card" href="{{ Site::phoneHref($site->phone) }}"><i class="bi bi-telephone"></i><div><b>{{ __('Phone') }}</b><p>{{ $site->phone }}</p></div></a>
                    @endif
                    @if($wa = Site::whatsapp())
                        <a class="xs-contact-card" href="{{ $wa }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i><div><b>WhatsApp</b><p>{{ $site->whatsapp }}</p></div></a>
                    @endif
                    @if(@$site->email)
                        <a class="xs-contact-card" href="mailto:{{ $site->email }}"><i class="bi bi-envelope"></i><div><b>{{ __('Email') }}</b><p>{{ $site->email }}</p></div></a>
                    @endif
                    @if($h = Site::t($site, 'business_hours'))
                        <div class="xs-contact-card"><i class="bi bi-clock"></i><div><b>{{ __('Office hours') }}</b><p>{{ $h }}</p></div></div>
                    @endif
                </div>
            </div>
            <div class="col-lg-7">
                <form class="xs-form verify-gcaptcha" action="{{ route('contact.submit') }}" method="POST" novalidate>
                    @csrf
                    @include('web.partials.honeypot')
                    <input type="hidden" name="type" value="contact">
                    <h2>{{ __('Send us a message') }}</h2>
                    <p class="xs-muted">{{ __('For a price or a sample, the inquiry form gets you a faster answer.') }} <a href="{{ route('inquiry') }}">{{ __('Send an Inquiry') }}</a></p>
                    @include('web.partials.form_errors')
                    <div class="row g-3">
                        <div class="col-md-6"><label class="xs-label" for="c-name">{{ __('Your name') }} <span>*</span></label><input class="form-control" id="c-name" name="name" value="{{ old('name') }}" maxlength="120" autocomplete="name" required></div>
                        <div class="col-md-6"><label class="xs-label" for="c-company">{{ __('Company') }}</label><input class="form-control" id="c-company" name="company" value="{{ old('company') }}" maxlength="150" autocomplete="organization"></div>
                        <div class="col-md-6"><label class="xs-label" for="c-email">{{ __('Email') }}</label><input class="form-control" id="c-email" type="email" name="email" value="{{ old('email') }}" maxlength="190" autocomplete="email"></div>
                        <div class="col-md-6"><label class="xs-label" for="c-phone">{{ __('Phone or WhatsApp') }}</label><input class="form-control" id="c-phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel"></div>
                        <div class="col-12"><small class="xs-muted">{{ __('Give an email or a phone number, so we can reply.') }}</small></div>
                        <div class="col-12"><label class="xs-label" for="c-subject">{{ __('Subject') }} <span>*</span></label><input class="form-control" id="c-subject" name="subject" value="{{ old('subject') }}" maxlength="255" required></div>
                        <div class="col-12"><label class="xs-label" for="c-message">{{ __('Message') }} <span>*</span></label><textarea class="form-control" id="c-message" name="message" rows="5" maxlength="3000" required>{{ old('message') }}</textarea></div>
                        <div class="col-12"><x-captcha /></div>
                        <div class="col-12"><button class="xs-btn xs-btn-accent xs-btn-lg" type="submit"><i class="bi bi-send"></i> {{ __('Send message') }}</button></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

@if($map !== '')
<section class="xs-map">
    <iframe title="{{ __('Map of our office') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q={{ rawurlencode($map) }}&output=embed"></iframe>
</section>
@endif
@endsection
