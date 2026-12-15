@extends('web.layouts.master')
@php
    use App\Lib\Site;
    $c = $inquiryContent;
    $byCategory = $products->groupBy(fn ($p) => $p['category'] ?: __('Other'));
    $chosen = old('product_id', $product['id'] ?? null);
@endphp

@section('content')
@include('web.partials.page_hero', ['head' => ['kicker' => Site::t($c, 'kicker'), 'title' => Site::t($c, 'title') ?: __('Send an Inquiry'), 'text' => Site::t($c, 'description'), 'crumb' => __('Inquiry')]])

<section class="xs-section">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                @if(session('inquiry_sent'))
                    <div class="xs-thanks">
                        <i class="bi bi-check2-circle"></i>
                        <h2>{{ __('Thank you, your inquiry has reached us') }}</h2>
                        <p>{{ Site::t($c, 'thank_you') ?: __('A merchandiser will reply with factory options and a price.') }}</p>
                        <a class="xs-btn xs-btn-outline" href="{{ route('products') }}">{{ __('Back to products') }}</a>
                    </div>
                @else
                <form class="xs-form verify-gcaptcha" action="{{ route('inquiry.submit') }}" method="POST" novalidate>
                    @csrf
                    @include('web.partials.honeypot')
                    <input type="hidden" name="type" value="inquiry">
                    @include('web.partials.form_errors')

                    <h2 class="xs-form-step"><span>1</span> {{ __('About you') }}</h2>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="xs-label" for="i-name">{{ __('Your name') }} <span>*</span></label><input class="form-control" id="i-name" name="name" value="{{ old('name') }}" maxlength="120" autocomplete="name" required></div>
                        <div class="col-md-6"><label class="xs-label" for="i-company">{{ __('Company / brand') }} <span>*</span></label><input class="form-control" id="i-company" name="company" value="{{ old('company') }}" maxlength="150" autocomplete="organization" required></div>
                        <div class="col-md-6"><label class="xs-label" for="i-email">{{ __('Email') }} <span>*</span></label><input class="form-control" id="i-email" type="email" name="email" value="{{ old('email') }}" maxlength="190" autocomplete="email" required></div>
                        <div class="col-md-6"><label class="xs-label" for="i-phone">{{ __('Phone or WhatsApp') }}</label><input class="form-control" id="i-phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel" placeholder="+49 …"></div>
                        <div class="col-md-6">
                            <label class="xs-label" for="i-country">{{ __('Country') }} <span>*</span></label>
                            <input class="form-control" id="i-country" name="country" value="{{ old('country') }}" maxlength="80" list="xs-countries" autocomplete="country-name" required>
                            <datalist id="xs-countries">@foreach($countries as $name)<option value="{{ $name }}">@endforeach</datalist>
                        </div>
                    </div>

                    <h2 class="xs-form-step"><span>2</span> {{ __('What you need') }}</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="xs-label" for="i-product">{{ __('Product line') }}</label>
                            <select class="form-select" id="i-product" name="product_id">
                                <option value="">{{ __('Not listed / several styles') }}</option>
                                @foreach($byCategory as $group => $items)
                                    <optgroup label="{{ $group }}">
                                        @foreach($items as $p)<option value="{{ $p['id'] }}" @selected((int) $chosen === $p['id'])>{{ $p['name'] }}</option>@endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6"><label class="xs-label" for="i-qty">{{ __('Quantity (pieces)') }} <span>*</span></label><input class="form-control" id="i-qty" type="number" name="quantity" value="{{ old('quantity') }}" min="1" max="10000000" step="1" inputmode="numeric" required></div>
                        <div class="col-md-6"><label class="xs-label" for="i-ship">{{ __('Goods needed by (ship date)') }}</label><input class="form-control" id="i-ship" type="date" name="ship_by" value="{{ old('ship_by') }}" min="{{ now()->addDay()->toDateString() }}"></div>
                        <div class="col-md-6"><label class="xs-label" for="i-price">{{ __('Target price per piece (USD)') }}</label><input class="form-control" id="i-price" type="number" name="target_price" value="{{ old('target_price') }}" min="0" max="100000" step="0.01" inputmode="decimal"></div>
                        <div class="col-12"><label class="xs-label" for="i-message">{{ __('Style details') }} <span>*</span></label><textarea class="form-control" id="i-message" name="message" rows="5" maxlength="3000" required placeholder="{{ __('Fabric and weight, colours, size range, print or embroidery, packing, delivery terms (FOB / CIF)…') }}">{{ old('message') }}</textarea></div>
                        <div class="col-12"><x-captcha /></div>
                        <div class="col-12 d-flex flex-wrap gap-3 align-items-center">
                            <button class="xs-btn xs-btn-accent xs-btn-lg" type="submit"><i class="bi bi-send"></i> {{ __('Send Inquiry') }}</button>
                            <small class="xs-muted">{{ __('We use your details only to answer this inquiry.') }}</small>
                        </div>
                    </div>
                </form>
                @endif
            </div>
            <div class="col-lg-4">
                <aside class="xs-aside">
                    <h3>{{ __('What happens next') }}</h3>
                    <ol class="xs-mini-steps">
                        <li>{{ __('We check your style with suitable factories.') }}</li>
                        <li>{{ __('You get a costing and a sample plan.') }}</li>
                        <li>{{ __('Once the sample is approved, we confirm the order and ship date.') }}</li>
                    </ol>
                    @if($rt = Site::t($c, 'reply_time'))<p class="xs-aside-note"><i class="bi bi-lightning-charge"></i> {{ $rt }}</p>@endif
                    @if($wa = Site::whatsapp())<a class="xs-btn xs-btn-outline w-100" href="{{ $wa }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> {{ __('Talk on WhatsApp') }}</a>@endif
                </aside>
            </div>
        </div>
    </div>
</section>
@endsection
