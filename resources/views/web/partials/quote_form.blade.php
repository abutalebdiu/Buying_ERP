{{-- Quotation request on a product page. Expects $product. --}}
<section class="dna-section quote-section" id="quote">
    <div class="dna-container quote-wrap">
        <div class="quote-intro">
            <span class="eyebrow">Get a price</span>
            <h2 class="h2">Request a quotation</h2>
            <p>Tell us how to reach you about <strong>{{ $product['name'] }}</strong>. A phone number or an email address is enough.</p>
        </div>

        <form class="contact-form verify-gcaptcha" action="{{ route('contact.submit') }}" method="POST">
            @csrf
            @include('web.partials.honeypot')
            @if ($errors->any())
                <div class="form-note" role="alert" style="color:#b42318"><ul style="margin:0;padding-left:1.1em">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif
            <input type="hidden" name="type" value="quote">
            <input type="hidden" name="product_id" value="{{ $product['id'] }}">
            <label for="quote-name">Name *<input id="quote-name" type="text" name="name" value="{{ old('name') }}" maxlength="120" autocomplete="name" required></label>
            <label for="quote-phone">Phone / WhatsApp<input id="quote-phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel"></label>
            <label for="quote-email">Email<input id="quote-email" type="email" name="email" value="{{ old('email') }}" maxlength="190" autocomplete="email"></label>
            <label for="quote-company">Company / factory<input id="quote-company" type="text" name="company" value="{{ old('company') }}" maxlength="150" autocomplete="organization"></label>
            <label for="quote-message">What do you need?<textarea id="quote-message" name="message" rows="4" maxlength="3000">{{ old('message') }}</textarea></label>
            <x-captcha />
            <button type="submit">Send request</button>
        </form>
    </div>
</section>
