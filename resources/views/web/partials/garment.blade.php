{{-- A simple line drawing of a garment, used where no photo has been uploaded. $icon: one of App\Lib\Site::ICONS. --}}
<svg class="xs-garment" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">
@switch($icon ?? 'tshirt')
    @case('shirt')
        <path d="M24 8l-12 6-6 14 7 3 3-6v31h32V25l3 6 7-3-6-14-12-6"/><path d="M24 8l8 9 8-9M32 17v39"/><path d="M24 8l-2 7 10 2M40 8l2 7-10 2"/><circle cx="35" cy="26" r=".8"/><circle cx="35" cy="34" r=".8"/><circle cx="35" cy="42" r=".8"/>
        @break
    @case('sweater')
        <path d="M24 8c2 4 5 6 8 6s6-2 8-6l12 6 6 36h-8l-4-26v32H18V24l-4 26H6l6-36z"/><path d="M18 52h28M18 48h28M7 46h7M50 46h7"/>
        @break
    @case('denim')
        <path d="M16 6h32l4 52H38L32 22l-6 36H12z"/><path d="M16 12h32M24 12v6c0 3-3 5-7 5M40 12v6c0 3 3 5 7 5"/>
        @break
    @case('jacket')
        <path d="M22 8l-10 5-6 37h8l3-22v28h30V28l3 22h8l-6-37-10-5"/><path d="M22 8c0 5 4 9 10 9s10-4 10-9M32 17v39"/><path d="M22 36h6M36 36h6"/>
        @break
    @case('kids')
        <path d="M24 10l-9 5-5 10 6 3 3-4v14l-3 16h10l6-10 6 10h10l-3-16V24l3 4 6-3-5-10-9-5c-1 3-4 5-8 5s-7-2-8-5z"/><circle cx="32" cy="30" r="1"/>
        @break
    @case('active')
        <path d="M22 6v8c0 6-4 10-4 18v24h28V32c0-8-4-12-4-18V6"/><path d="M22 14c3 3 6 4 10 4s7-1 10-4"/><path d="M18 40h28"/>
        @break
    @case('home')
        <rect x="8" y="34" width="48" height="10" rx="3"/><rect x="12" y="22" width="40" height="12" rx="3"/><rect x="16" y="12" width="32" height="10" rx="3"/><path d="M8 50h48M20 44v6M44 44v6"/>
        @break
    @case('dress')
        <path d="M25 6v8l-3 8 4 6-12 28h36L38 28l4-6-3-8V6"/><path d="M25 14c2 2 4 3 7 3s5-1 7-3M26 28h12"/>
        @break
    @case('under')
        <path d="M10 18h44l-2 12c-2 10-8 16-14 20l-6-10-6 10c-6-4-12-10-14-20z"/><path d="M10 24h44"/>
        @break
    @default
        <path d="M23 8l-11 6-7 12 8 4 4-5v31h30V25l4 5 8-4-7-12-11-6c-1 4-5 7-9 7s-8-3-9-7z"/>
@endswitch
</svg>
