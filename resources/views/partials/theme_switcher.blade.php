{{--
    Theme switcher — shared by the admin, employee and customer portals.

    Applies the change to the page immediately and saves it in the background,
    so the UI never waits for the round trip. A signed-in account gets it stored
    on their row; a guest keeps it in their own browser only.
--}}
@php
    use App\Lib\Theme;
    $currentColor = Theme::color();
    $currentMode  = Theme::mode();
@endphp

<div class="dropdown theme-switcher">
    <button class="btn btn-sm btn-action" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside"
            title="{{ __('Theme') }}" aria-label="{{ __('Theme') }}">
        <i class="las la-palette"></i>
    </button>

    <div class="dropdown-menu dropdown-menu-end p-3" style="min-width: 15rem">
        <div class="small fw-semibold text-muted mb-2">@lang('Accent colour')</div>

        <div class="theme-swatches mb-3">
            @foreach (Theme::PRESETS as $name => $hex)
                <button type="button"
                        class="theme-swatch @if ($currentColor === $hex) is-active @endif"
                        style="--swatch: {{ $hex }}"
                        data-theme-color="{{ $hex }}"
                        title="{{ __($name) }}" aria-label="{{ __($name) }}"></button>
            @endforeach
        </div>

        <div class="small fw-semibold text-muted mb-2">@lang('Appearance')</div>

        <div class="btn-group w-100" role="group">
            @foreach (['light' => 'la-sun', 'dark' => 'la-moon', 'system' => 'la-desktop'] as $mode => $icon)
                <button type="button"
                        class="btn btn-sm {{ $currentMode === $mode ? 'btn-primary' : 'btn-outline-primary' }}"
                        data-theme-mode="{{ $mode }}">
                    <i class="las {{ $icon }}"></i> @lang(ucfirst($mode))
                </button>
            @endforeach
        </div>

        @unless (Theme::canPersist())
            <div class="small text-muted mt-2">
                @lang('Saved in this browser only')
            </div>
        @endunless
    </div>
</div>

@once
    @push('style')
        <style>
            .theme-swatches { display: grid; grid-template-columns: repeat(4, 1fr); gap: .45rem; }
            .theme-swatch {
                width: 100%; aspect-ratio: 1; border-radius: 50%;
                background: var(--swatch); border: 2px solid transparent;
                box-shadow: 0 0 0 1px var(--border); cursor: pointer; padding: 0;
                transition: transform .15s ease, box-shadow .15s ease;
            }
            .theme-swatch:hover { transform: scale(1.1); }
            .theme-swatch.is-active { box-shadow: 0 0 0 2px var(--surface), 0 0 0 4px var(--swatch); }
        </style>
    @endpush

    @push('script')
        <script>
            (function () {
                'use strict';

                var root = document.documentElement;
                var url  = @json(route('theme.update'));
                var csrf = document.querySelector('meta[name="csrf-token"]');

                function persist(payload) {
                    // Applied already; this only records the choice. A failure
                    // must not undo what the user can already see.
                    if (!csrf) return;
                    fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf.content,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify(payload)
                    }).catch(function () { /* the local change stands */ });
                }

                document.addEventListener('click', function (e) {
                    var swatch = e.target.closest('[data-theme-color]');
                    if (swatch) {
                        var color = swatch.getAttribute('data-theme-color');
                        root.style.setProperty('--brand', color);
                        try { localStorage.setItem('themeColor', color); } catch (err) {}
                        document.querySelectorAll('[data-theme-color]').forEach(function (el) {
                            el.classList.toggle('is-active', el === swatch);
                        });
                        persist({ theme_color: color });
                        return;
                    }

                    var modeBtn = e.target.closest('[data-theme-mode]');
                    if (modeBtn) {
                        var mode = modeBtn.getAttribute('data-theme-mode');
                        root.setAttribute('data-theme', mode);
                        try { localStorage.setItem('themeMode', mode); } catch (err) {}
                        document.querySelectorAll('[data-theme-mode]').forEach(function (el) {
                            var on = el === modeBtn;
                            el.classList.toggle('btn-primary', on);
                            el.classList.toggle('btn-outline-primary', !on);
                        });
                        persist({ theme_mode: mode });
                    }
                });
            })();
        </script>
    @endpush
@endonce
