@php
    $site = \App\Lib\Site::settings();
    $name = \App\Lib\Site::name();
    $groups = \App\Lib\Site::categories()->where('depth', 0)->take(6);
    $policies = \App\Models\Setting\Frontend::where('data_keys', 'policy_pages.element')->orderBy('id')->get();
    $socials = array_filter([
        'facebook' => @$site->facebook_url,
        'linkedin' => @$site->linkedin_url,
        'instagram' => @$site->instagram_url,
        'youtube' => @$site->youtube_url,
    ]);
@endphp
<section class="xs-cta-band">
    <div class="container xs-cta-band-in">
        <div>
            <h2>{{ __('Planning your next season?') }}</h2>
            <p>{{ __('Send us your style, quantity and ship date. We reply with factory options, a costing and a sample plan.') }}</p>
        </div>
        <div class="xs-cta-band-actions">
            <a class="xs-btn xs-btn-accent xs-btn-lg" href="{{ route('inquiry') }}"><i class="bi bi-send"></i> {{ __('Send an Inquiry') }}</a>
            @if($wa = \App\Lib\Site::whatsapp())
                <a class="xs-btn xs-btn-ghost-light xs-btn-lg" href="{{ $wa }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> WhatsApp</a>
            @endif
        </div>
    </div>
</section>
<footer class="xs-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="xs-footer-brand">{{ $name }}</div>
                <p class="xs-footer-text">{{ \App\Lib\Site::t($site, 'tagline') }}</p>
                @if($socials)
                    <div class="xs-socials">
                        @foreach($socials as $icon => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($icon) }}"><i class="bi bi-{{ $icon }}"></i></a>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="col-6 col-lg-2">
                <h3>{{ __('Company') }}</h3>
                <ul>
                    <li><a href="{{ route('aboutus') }}">{{ __('About') }}</a></li>
                    <li><a href="{{ route('sourcing') }}">{{ __('Sourcing') }}</a></li>
                    <li><a href="{{ route('quality') }}">{{ __('Quality') }}</a></li>
                    <li><a href="{{ route('how.to.order') }}">{{ __('How to Order') }}</a></li>
                    <li><a href="{{ route('faq') }}">{{ __('FAQ') }}</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h3>{{ __('Products') }}</h3>
                <ul>
                    @forelse($groups as $g)
                        <li><a href="{{ route('products', ['category' => $g['id']]) }}">{{ $g['name'] }}</a></li>
                    @empty
                        <li><a href="{{ route('products') }}">{{ __('All products') }}</a></li>
                    @endforelse
                </ul>
            </div>
            <div class="col-lg-4">
                <h3>{{ __('Contact') }}</h3>
                <ul class="xs-footer-contact">
                    @if($addr = \App\Lib\Site::t($site, 'head_office'))
                        <li><i class="bi bi-geo-alt"></i><span>{!! nl2br(e($addr)) !!}</span></li>
                    @endif
                    @if(@$site->phone)
                        <li><i class="bi bi-telephone"></i><a href="{{ \App\Lib\Site::phoneHref($site->phone) }}">{{ $site->phone }}</a></li>
                    @endif
                    @if(@$site->email)
                        <li><i class="bi bi-envelope"></i><a href="mailto:{{ $site->email }}">{{ $site->email }}</a></li>
                    @endif
                </ul>
            </div>
        </div>
        <div class="xs-footer-bottom">
            <span>{{ \App\Lib\Site::t($site, 'copyright_text') ?: '© ' . now()->year . ' ' . $name }}</span>
            <span class="xs-footer-links">
                @foreach($policies as $policy)
                    <a href="{{ route('policy.pages', [slug((string) @$policy->data_values->title) ?: 'policy', $policy->id]) }}">{{ $policy->lang('title') }}</a>
                @endforeach
            </span>
        </div>
    </div>
</footer>
