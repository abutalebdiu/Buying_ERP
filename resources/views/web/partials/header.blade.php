@php
    $site = $site ?? null;
    $logoPath = @$site->logo ? 'assets/images/frontend/site_settings/' . $site->logo : null;
    $logo = $logoPath && is_file(public_path($logoPath))
        ? asset($logoPath)
        : asset('assets/web/images/tetra-logo.png');
    $phone = @$site->phone ?: '+88 02 48961697';
    $email = @$site->email ?: ($general->email_from ?? 'tetratech@gmail.com');
    $aboutActive = request()->routeIs('aboutus', 'company.profile', 'management.team');
    $productsActive = request()->routeIs('products', 'products.show');
    // The tree is flat and depth-first: every root starts a group, the rows after it belong to it.
    $categoryGroups = [];
    foreach ($navCategories ?? [] as $row) {
        if ($row['depth'] === 0) {
            $categoryGroups[] = ['root' => $row, 'children' => []];
        } elseif ($categoryGroups) {
            $categoryGroups[array_key_last($categoryGroups)]['children'][] = $row;
        }
    }
    // Open the group holding the category being viewed, else the first one.
    $currentCategory = $productsActive ? (int) request()->query('category') : 0;
    $activeGroup = 0;
    foreach ($categoryGroups as $i => $group) {
        if ($group['root']['id'] === $currentCategory || in_array($currentCategory, array_column($group['children'], 'id'), true)) {
            $activeGroup = $i;
            break;
        }
    }
@endphp
<header class="site-header" data-header>
    <div class="topbar">
        <div class="topbar-inner">
            <span class="topbar-note">{{ @$site->tagline ? \Illuminate\Support\Str::limit($site->tagline, 70) : 'Technology & automation for apparel and textile' }}</span>
            <div class="topbar-links">
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.6a1 1 0 0 1-.25 1z"/></svg>
                    {{ $phone }}
                </a>
                <a href="mailto:{{ $email }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5z"/></svg>
                    {{ $email }}
                </a>
            </div>
        </div>
    </div>

    <nav class="sh-nav" aria-label="Main navigation">
        <div class="sh-inner">
            <a class="sh-brand" href="{{ route('home') }}" aria-label="{{ @$site->company_name ?: 'Tetra Technology Ltd.' }} — home">
                <img src="{{ $logo }}" alt="{{ @$site->company_name ?: 'Tetra Technology Ltd.' }}" width="166" height="48">
            </a>

            <div class="nav-panel" id="nav-panel">
                <ul class="nav-menu">
                    <li><a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>{{ @$site->home_label ?: 'Home' }}</a></li>
                    <li class="sh-has-dd">
                        <a href="{{ route('aboutus') }}" @if($aboutActive) aria-current="page" @endif>{{ @$site->about_label ?: 'About Us' }}</a>
                        <button class="sh-dd-toggle" type="button" aria-label="Show About Us menu" aria-expanded="false"></button>
                        <ul class="sh-dd">
                            <li><a href="{{ route('aboutus') }}" @if(request()->routeIs('aboutus')) aria-current="page" @endif><strong>About Us</strong><small>Who we are and how we work</small></a></li>
                            <li><a href="{{ route('company.profile') }}" @if(request()->routeIs('company.profile')) aria-current="page" @endif><strong>Company Profile</strong><small>History, capability and catalogue</small></a></li>
                            <li><a href="{{ route('management.team') }}" @if(request()->routeIs('management.team')) aria-current="page" @endif><strong>Management Team</strong><small>The people behind Tetra</small></a></li>
                            <li><a href="{{ route('solutions') }}" @if(request()->routeIs('solutions')) aria-current="page" @endif><strong>Solutions</strong><small>What we deliver to factories</small></a></li>
                        </ul>
                    </li>
                    <li class="sh-has-dd has-mega">
                        <a href="{{ route('products') }}" @if($productsActive) aria-current="page" @endif>{{ @$site->products_label ?: 'Products' }}</a>
                        <button class="sh-dd-toggle" type="button" aria-label="Show Products menu" aria-expanded="false"></button>
                        <div class="sh-dd nav-mega">
                            <span class="mega-label">Browse by category &amp; brand</span>
                            @if($categoryGroups)
                                {{-- Desktop: categories on the left, the chosen one's items on the right. Mobile: accordion. --}}
                                <div class="mega-body">
                                <ul class="mega-tabs" data-mega>
                                    @foreach($categoryGroups as $i => $group)
                                        <li class="mega-group {{ $i === $activeGroup ? 'is-active' : '' }}">
                                            <div class="mega-head">
                                                <a class="mega-tab" href="{{ route('products', ['category' => $group['root']['id']]) }}">{{ $group['root']['title'] }}</a>
                                                @if($group['children'])
                                                    <button class="mega-expand" type="button" aria-label="Show {{ $group['root']['title'] }} items" aria-expanded="false" aria-controls="mega-pane-{{ $group['root']['id'] }}"></button>
                                                @endif
                                            </div>
                                            <div class="mega-pane {{ $group['children'] ? '' : 'is-empty' }}" id="mega-pane-{{ $group['root']['id'] }}">
                                                <a class="mega-pane-title" href="{{ route('products', ['category' => $group['root']['id']]) }}">{{ $group['root']['title'] }} <span aria-hidden="true">&rarr;</span></a>
                                                @if($group['children'])
                                                    <ul>
                                                        @foreach($group['children'] as $child)
                                                            <li class="sh-depth-{{ min($child['depth'], 3) }}">
                                                                <a href="{{ route('products', ['category' => $child['id']]) }}" @if($child['id'] === $currentCategory) aria-current="page" @endif>{{ $child['title'] }}</a>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                @else
                                                    <p>See every product in this category.</p>
                                                @endif
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                                </div>
                            @endif
                            <div class="mega-foot">
                                <a class="mega-all" href="{{ route('products') }}">View all products <span aria-hidden="true">&rarr;</span></a>
                                <a class="mega-cta" href="{{ route('contact') }}">Not sure what fits? <strong>Talk to an engineer <span aria-hidden="true">&rarr;</span></strong></a>
                            </div>
                        </div>
                    </li>
                    <li><a href="{{ route('partners') }}" @if(request()->routeIs('partners')) aria-current="page" @endif>Partners</a></li>
                    <li><a href="{{ route('events') }}" @if(request()->routeIs('events', 'events.show')) aria-current="page" @endif>Events</a></li>
                    <li><a href="{{ route('contact') }}" @if(request()->routeIs('contact')) aria-current="page" @endif>{{ @$site->contact_label ?: 'Contact' }}</a></li>
                </ul>
                <a href="{{ route('contact') }}" class="btn-dna btn-primary nav-cta-mobile">Request an offer</a>
            </div>

            <div class="sh-actions">
                <button class="icon-btn" type="button" data-search-open aria-label="Search products" aria-haspopup="dialog">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <kbd>/</kbd>
                </button>
                <a href="{{ route('contact') }}" class="btn-dna btn-primary nav-cta">Request an offer</a>
                <button class="sh-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="nav-panel">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </div>
    </nav>
</header>

{{-- Search dialog: filters the product list in the page, Enter goes to the full results. --}}
<div class="search-dialog" data-search hidden>
    <div class="search-card" role="dialog" aria-modal="true" aria-label="Search products">
        <form action="{{ route('products') }}" method="get" class="search-form" role="search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" name="q" placeholder="Search machines, software, brands…" aria-label="Search products" autocomplete="off" data-search-input>
            <button type="button" class="search-esc" data-search-close aria-label="Close search">Esc</button>
        </form>
        <ul class="search-results" data-search-results aria-live="polite"></ul>
        <div class="search-quick">
            <span>Quick links</span>
            <a href="{{ route('products') }}">All products</a>
            <a href="{{ route('solutions') }}">Solutions</a>
            <a href="{{ route('events') }}">Events</a>
            <a href="{{ route('contact') }}">Contact sales &amp; service</a>
        </div>
    </div>
    <script type="application/json" data-search-index>{!! json_encode($navSearch ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
</div>
