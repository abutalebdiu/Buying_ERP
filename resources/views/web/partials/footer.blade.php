@php
    $site = $site ?? null;
    $siteName = @$site->company_name ?: ($general->site_name ?? 'Tetra Technology Ltd.');
    $contactEmail = @$site->email ?: ($general->email_from ?? 'tetratech@gmail.com');
    $phone = @$site->phone ?: '+88 02 48961697';
    $website = @$site->website ?: 'https://www.tetramns.com';
    $headOffice = @$site->head_office ?: 'House # 7 (2-A), Road # 14/C, Sector # 4, Uttara, Dhaka-1230, Bangladesh';
    $whatsapp = \App\Lib\WhatsApp::link(@$site->whatsapp);
    $footerSolutions = getContent('solutions_section.element', false, 5, true);
    $footerProducts = getContent('products.element', false, 5, true);
    $socials = array_filter([
        'Facebook' => @$site->facebook_url,
        'LinkedIn' => @$site->linkedin_url,
        'YouTube' => @$site->youtube_url,
    ]);
    $socialIcons = [
        'Facebook' => 'M14 8h3V4h-3a4 4 0 0 0-4 4v2H8v4h2v8h4v-8h3l1-4h-4V8z',
        'LinkedIn' => 'M4 4a2 2 0 1 1 0 4 2 2 0 0 1 0-4zM2 9h4v12H2zM9 9h4v1.7A4.4 4.4 0 0 1 17 9c3 0 4 2 4 5v7h-4v-6c0-1.5-.3-3-2-3s-2.2 1.3-2.2 3v6H9z',
        'YouTube' => 'M22 8.2a3 3 0 0 0-2.1-2.1C18 5.6 12 5.6 12 5.6s-6 0-7.9.5A3 3 0 0 0 2 8.2 31 31 0 0 0 1.6 12 31 31 0 0 0 2 15.8a3 3 0 0 0 2.1 2.1c1.9.5 7.9.5 7.9.5s6 0 7.9-.5a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .4-3.8 31 31 0 0 0-.4-3.8zM10 15V9l5.2 3z',
    ];
    $showCta = !request()->routeIs('contact');
@endphp
<footer class="site-footer">
    @if($showCta)
    <section class="footer-cta" data-reveal>
        <div class="footer-cta-inner">
            <div>
                <span class="eyebrow eyebrow-light">Let's build your next production line</span>
                <h2>Ready to modernise your factory floor?</h2>
                <p>Machines, software, installation and after-sales service — from one team in Dhaka.</p>
            </div>
            <div class="footer-cta-actions">
                <a href="{{ route('contact') }}" class="btn-dna btn-light">Request an offer</a>
                @if($whatsapp)
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn-dna btn-ghost-light">Chat on WhatsApp</a>
                @else
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="btn-dna btn-ghost-light">Call {{ $phone }}</a>
                @endif
            </div>
        </div>
    </section>
    @endif

    <div class="footer-main">
        <div class="footer-brand">
            <h3>{{ $siteName }}</h3>
            <p>{{ @$site->tagline ?: 'Technology and automation solutions for the apparel and textile industries in Bangladesh.' }}</p>
            <form class="footer-subscribe" action="{{ route('subscribe') }}" method="post" data-subscribe novalidate>
                @csrf
                <label for="footer-subscribe-email">Product news &amp; event invitations</label>
                <div class="footer-subscribe-row">
                    <input id="footer-subscribe-email" type="email" name="email" placeholder="you@company.com" required autocomplete="email">
                    <button type="submit">Subscribe</button>
                </div>
                <small class="footer-subscribe-msg" role="status" aria-live="polite"></small>
            </form>
            @if($socials)
                <div class="footer-social">
                    @foreach($socials as $label => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ $label }}">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $socialIcons[$label] }}"/></svg>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <nav class="footer-col" aria-label="Quick links">
            <h4>{{ @$site->quick_links_title ?: 'Quick Links' }}</h4>
            <ul>
                <li><a href="{{ route('aboutus') }}">{{ @$site->about_label ?: 'About Us' }}</a></li>
                <li><a href="{{ route('company.profile') }}">Company Profile</a></li>
                <li><a href="{{ route('management.team') }}">Management Team</a></li>
                <li><a href="{{ route('partners') }}">Partners</a></li>
                <li><a href="{{ route('events') }}">Events</a></li>
                @if(getContent('faq_section.element', false, 1)->isNotEmpty())<li><a href="{{ route('faq') }}">FAQ</a></li>@endif
                <li><a href="{{ route('contact') }}">{{ @$site->contact_label ?: 'Contact' }}</a></li>
            </ul>
        </nav>

        <nav class="footer-col" aria-label="Products">
            <h4>{{ @$site->products_title ?: 'Products' }}</h4>
            <ul>
                @foreach($footerProducts as $product)
                    <li><a href="{{ route('products.show', $product->id) }}">{{ @$product->data_values->name ?: @$product->data_values->title }}</a></li>
                @endforeach
                <li><a href="{{ route('products') }}" class="footer-more">All products &rarr;</a></li>
            </ul>
        </nav>

        <nav class="footer-col" aria-label="Solutions">
            <h4>{{ @$site->solutions_title ?: 'Solutions' }}</h4>
            <ul>
                @foreach($footerSolutions as $solution)
                    <li><a href="{{ route('solutions') }}">{{ @$solution->data_values->title }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="footer-col footer-contact">
            <h4>{{ @$site->contact_title ?: 'Contact Us' }}</h4>
            <ul>
                <li>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>
                    <a href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($headOffice) }}" target="_blank" rel="noopener">
                        <span class="footer-small">{{ @$site->office_title ?: 'Head Office' }}</span>{{ $headOffice }}
                    </a>
                </li>
                @if(@$site->secondary_office)
                    <li>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21V8l9-5 9 5v13h-6v-7H9v7z"/></svg>
                        <span>{{ $site->secondary_office }}</span>
                    </li>
                @endif
                <li>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.6a1 1 0 0 1-.25 1z"/></svg>
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a>
                </li>
                <li>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5z"/></svg>
                    <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                </li>
                <li>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm6.9 6h-3a15 15 0 0 0-1.3-3.9A8 8 0 0 1 18.9 8zM12 4c.8 1.2 1.5 2.5 1.9 4h-3.8c.4-1.5 1.1-2.8 1.9-4zM4.3 14a8 8 0 0 1 0-4h3.4a16 16 0 0 0 0 4zm.8 2h3a15 15 0 0 0 1.3 3.9A8 8 0 0 1 5.1 16zM8 8H5.1a8 8 0 0 1 4.3-3.9C8.8 5.3 8.4 6.6 8 8zm4 12c-.8-1.2-1.5-2.5-1.9-4h3.8c-.4 1.5-1.1 2.8-1.9 4zm2.3-6H9.7a14 14 0 0 1 0-4h4.6a14 14 0 0 1 0 4zm.3 5.9c.6-1.2 1-2.5 1.3-3.9h3a8 8 0 0 1-4.3 3.9zM16.3 14a16 16 0 0 0 0-4h3.4a8 8 0 0 1 0 4z"/></svg>
                    <a href="{{ $website }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://#', '', $website) }}</a>
                </li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom-bar">
        <span>&copy; {{ now()->year }} {{ $siteName }}. {{ @$site->copyright_text ?: 'All Rights Reserved.' }}</span>
        <span>{{ @$site->location ?: 'Dhaka, Bangladesh' }}</span>
        <button type="button" class="to-top" data-to-top aria-label="Back to top">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 14 6-6 6 6"/></svg>
        </button>
    </div>
</footer>
