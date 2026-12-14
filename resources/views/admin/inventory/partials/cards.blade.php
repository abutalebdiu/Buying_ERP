{{-- A row of figure cards: $cards = [[label, value, sub, icon, colour], ...]. --}}
<div class="row g-3 mt-0">
    @foreach ($cards as [$label, $value, $sub, $icon, $color])
        <div class="col-6 col-lg-3">
            <div class="card h-100 mb-0 border-start border-3 border-{{ $color }}">
                <div class="card-body py-3">
                    <div class="text-muted small text-uppercase"><i class="bi {{ $icon }}"></i> {{ __($label) }}</div>
                    <div class="fs-4 fw-semibold">{{ $value }}</div>
                    <div class="small text-muted">{{ $sub }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>
