{{--
    Floating Call / WhatsApp / Contact tabs on every public page. A product page
    passes $contactTabs so the WhatsApp message and the form name the product.
--}}
@php
    $tabSite = getContent('site_settings.content', true)?->data_values;
    $tabPhone = preg_replace('/[^0-9+]/', '', (string) @$tabSite->phone);
    $tabWhatsapp = $contactTabs['whatsapp'] ?? \App\Lib\WhatsApp::link(@$tabSite->whatsapp);
    $tabContact = $contactTabs['contact'] ?? (request()->routeIs('contact') ? null : route('contact'));
@endphp
<div class="contact-tabs" aria-label="Contact options">
    @if($tabWhatsapp)
        <a class="contact-tab whatsapp" href="{{ $tabWhatsapp }}" target="_blank" rel="noopener">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M12 2C6.5 2 2 6.2 2 11.5c0 1.9.6 3.6 1.6 5.1L2 22l5.6-1.5c1.3.7 2.8 1 4.4 1 5.5 0 10-4.2 10-9.5S17.5 2 12 2z"/></svg>
            <span>WhatsApp</span>
        </a>
    @endif
    @if($tabPhone)
        <a class="contact-tab call" href="tel:{{ $tabPhone }}">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.6a1 1 0 0 1-.25 1z"/></svg>
            <span>Call</span>
        </a>
    @endif
    @if($tabContact)
        <a class="contact-tab contact" href="{{ $tabContact }}">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5z"/></svg>
            <span>Contact Us</span>
        </a>
    @endif
</div>
