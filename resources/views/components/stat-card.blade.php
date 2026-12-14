@props([
    'label',
    'value',
    'icon'  => 'bi-graph-up',
    'url'   => null,
    'tone'  => 'brand',      // brand | success | warning | danger | info | neutral
    'money' => false,        // prefix the currency symbol and group the digits
    'hint'  => null,
])

{{--
    One statistic. The dashboard used to repeat 18 lines of markup per figure,
    identical except for the label, value, icon and link — so it is declared
    once here instead.

    $tone only picks an accent; it never changes the layout, so a wall of these
    stays visually even.
--}}
@php
    $display = $money
        ? ((float) $value < -0.004 ? '−' : '') . gs('cur_sym') . number_format(abs((float) $value), 2)
        // A fractional quantity handed in as text keeps its decimals.
        : (is_numeric($value)
            ? number_format((float) $value, is_string($value) && str_contains($value, '.') ? 2 : 0)
            : $value);
@endphp

<{{ $url ? 'a' : 'div' }} @if ($url) href="{{ $url }}" @endif
    class="stat-card stat-card--{{ $tone }}">

    <div class="stat-card__icon"><i class="bi {{ $icon }}"></i></div>

    <div class="stat-card__body">
        <div class="stat-card__label">{{ __($label) }}</div>
        <div class="stat-card__value" title="{{ $display }}">{{ $display }}</div>
        @if ($hint)
            <div class="stat-card__hint">{{ __($hint) }}</div>
        @endif
    </div>

    @if ($url)
        <i class="bi bi-arrow-right-short stat-card__go"></i>
    @endif
</{{ $url ? 'a' : 'div' }}>
