@extends('web.layouts.master')

@section('content')
<main>
    @if($contactContent)
    <section class="contact-hero">
        <span class="about-kicker">{{ @$contactContent->kicker }}</span>
        <h1>{{ @$contactContent->title }}</h1>
        <p>{{ @$contactContent->description }}</p>
    </section>
    <section class="contact-layout">
        <div class="contact-info reveal">
            <span class="section-label">{{ @$contactContent->info_label }}</span>
            <h2>{{ @$contactContent->info_title }}</h2>
            <div class="contact-block">
                <h3>{{ @$contactContent->primary_office_title }}</h3>
                <p>{{ @$site->head_office }}</p>
            </div>
            <div class="contact-block">
                <h3>{{ @$contactContent->secondary_office_title }}</h3>
                <p>{{ @$site->secondary_office }}</p>
            </div>
            <div class="contact-methods">
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', @$site->phone) }}"><span>{{ @$site->phone_label }}</span><strong>{{ @$site->phone }}</strong></a>
                <a href="mailto:{{ @$site->email }}"><span>{{ @$site->email_label }}</span><strong>{{ @$site->email }}</strong></a>
                <a href="{{ @$site->website }}" target="_blank" rel="noopener"><span>{{ @$site->website_label }}</span><strong>{{ preg_replace('#^https?://#', '', @$site->website) }}</strong></a>
            </div>
        </div>
        <form class="contact-form reveal verify-gcaptcha" action="{{ route('contact.submit') }}" method="POST">
            @csrf
            @include('web.partials.honeypot')
            <span class="section-label">{{ @$contactContent->form_label }}</span>
            <h2>{{ @$contactContent->form_title }}</h2>
            @if ($errors->any())
                <div class="form-note" role="alert" style="color:#b42318"><ul style="margin:0;padding-left:1.1em">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif
            @if($product)
                <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                <p class="form-note">Enquiry about: <strong>{{ $product['name'] }}</strong></p>
            @endif
            <label for="name">{{ @$contactContent->name_label }}<input id="name" type="text" name="name" value="{{ old('name', $user->name ?? '') }}" maxlength="120" autocomplete="name" required></label>
            <label for="email">{{ @$contactContent->email_label }}<input id="email" type="email" name="email" value="{{ old('email', $user->email ?? '') }}" maxlength="190" autocomplete="email"></label>
            <label for="phone">{{ @$contactContent->phone_label }}<input id="phone" type="tel" name="phone" value="{{ old('phone', $user->mobile ?? '') }}" maxlength="30" autocomplete="tel"></label>
            <p class="form-note">Give a phone number or an email address, so we can reply.</p>
            <label for="subject">{{ @$contactContent->subject_label }}<input id="subject" type="text" name="subject" value="{{ old('subject', $product ? 'Enquiry: ' . $product['name'] : '') }}" maxlength="255" required></label>
            <label for="message">{{ @$contactContent->message_label }}<textarea id="message" name="message" rows="5" maxlength="3000" required>{{ old('message') }}</textarea></label>
            <x-captcha />
            <button type="submit">{{ @$contactContent->submit_label }}</button>
        </form>
    </section>
    <section class="contact-map reveal">
        <div>
            <span class="section-label">{{ @$contactContent->map_label }}</span>
            <h2>{{ @$contactContent->map_title }}</h2>
            <p>{{ @$contactContent->map_description }}</p>
        </div>
        @if(@$site->head_office)
            <iframe class="map-frame" title="Map of our head office" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                    src="https://www.google.com/maps?q={{ rawurlencode($site->head_office) }}&output=embed"></iframe>
            <p class="map-links">
                <a href="https://www.google.com/maps/dir/?api=1&destination={{ rawurlencode($site->head_office) }}" target="_blank" rel="noopener">Directions: {{ @$contactContent->primary_office_title ?: 'Head Office' }} &nearr;</a>
                @if(@$site->secondary_office)
                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ rawurlencode($site->secondary_office) }}" target="_blank" rel="noopener">Directions: {{ @$contactContent->secondary_office_title ?: 'Second Office' }} &nearr;</a>
                @endif
            </p>
        @endif
    </section>
    @endif
</main>
@endsection
