@push('style')
<style>
    .floor { max-width: 760px; margin: 0 auto; }
    .floor .floor-card { border-radius: 14px; }
    .floor .tap-row { display: flex; align-items: center; gap: .5rem; padding: .55rem .25rem; border-bottom: 1px solid var(--bs-border-color, #e5e7eb); }
    .floor .tap-row:last-child { border-bottom: 0; }
    .floor .tap-name { flex: 1 1 auto; min-width: 0; line-height: 1.2; }
    .floor .tap-name small { display: block; opacity: .7; }
    .floor .tap-btn { width: 56px; height: 56px; border-radius: 50%; font-size: 1.6rem; line-height: 1; display: inline-flex; align-items: center; justify-content: center; padding: 0; touch-action: manipulation; }
    .floor .tap-qty { width: 3.2rem; text-align: center; font-size: 1.5rem; font-weight: 700; }
    .floor .count-box { text-align: center; border-radius: 12px; padding: .5rem .25rem; border: 2px solid transparent; }
    .floor .count-box .n { font-size: 2rem; font-weight: 700; line-height: 1.1; }
    .floor .count-box.is-over { border-color: var(--bs-danger, #dc3545); }
    .floor .big-btn { min-height: 52px; font-size: 1.05rem; border-radius: 12px; }
    .floor .stage-pick .btn { min-height: 52px; }
    .floor .sev-critical { color: var(--bs-danger, #dc3545); }
    .floor .sev-major { color: var(--bs-warning-text-emphasis, #b45309); }
    @media (max-width: 575px) { .floor .tap-btn { width: 62px; height: 62px; } }
</style>
@endpush
