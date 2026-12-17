@extends('admin.layouts.app', ['title' => 'Count Defects'])
@include('admin.quality.floor._style')
@section('panel')
@php
    $limits = collect(['critical', 'major', 'minor'])->mapWithKeys(fn ($s) => [$s => $plan[$s]['ac'] ?? null]);
    $useBn = app()->getLocale() === 'bn';
@endphp
<div class="floor" data-floor data-tap-url="{{ route('admin.floor.tap', $item->id) }}">
    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
        <div>
            <a href="{{ route('admin.floor.index') }}" class="small"><i class="bi bi-arrow-left"></i> @lang('On the Floor')</a>
            <h5 class="mb-0 mt-1">{{ $item->code }} · {{ __($types[$item->type ?? ''] ?? $item->type) }}</h5>
            <div class="small text-muted">{{ $order->oid ?? '' }} · {{ $order->buyer ?? '' }} · {{ $factory }}</div>
        </div>
        <a href="{{ route('admin.inspection.show', $item->id) }}" class="btn btn-sm btn-outline-secondary">@lang('Full page')</a>
    </div>

    <div class="card floor-card mb-3">
        <div class="card-body py-2">
            @if ($plan)
                <div class="small text-muted mb-2">
                    @lang('Lot') {{ number_format((float) $item->lot_qty) }} · @lang('Check') <strong>{{ $plan['sample'] }}</strong> @lang('pcs')
                    · @lang('Accept up to'): C {{ $limits['critical'] }} / M {{ $limits['major'] }} / m {{ $limits['minor'] }}
                </div>
            @else
                <div class="small text-warning mb-2">@lang('Choose an AQL plan and a lot qty on the full page before finishing.')</div>
            @endif
            <div class="row g-2">
                @foreach ($severities as $k => $label)
                    @php $n = (int) $item->{$k}; $over = $limits[$k] !== null && $n > $limits[$k]; @endphp
                    <div class="col-4">
                        <div class="count-box bg-body-tertiary {{ $over ? 'is-over' : '' }}" data-count="{{ $k }}" data-limit="{{ $limits[$k] ?? '' }}">
                            <div class="n sev-{{ $k }}">{{ $n }}</div>
                            <div class="small">@lang($label)</div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="text-center mt-2 small" data-verdict>
                @if ($finished)
                    <span class="badge fs-6 bg-{{ $item->result === 'pass' ? 'success' : 'danger' }}">{{ $item->result === 'pass' ? __('Passed') : __('Failed') }}</span>
                @elseif ($plan)
                    @php $now = \App\Support\Qc::result($plan, (int) $item->critical, (int) $item->major, (int) $item->minor); @endphp
                    <span class="badge bg-{{ $now === 'pass' ? 'success' : 'danger' }}">{{ $now === 'pass' ? __('Within limits so far') : __('Over the limit') }}</span>
                @endif
            </div>
        </div>
    </div>

    <div class="alert alert-danger d-none py-2" data-error role="alert"></div>

    <div class="card floor-card mb-3">
        <div class="card-body py-1">
            @forelse ($defects as $d)
                <div class="tap-row" data-defect="{{ $d->id }}">
                    <div class="tap-name">
                        <strong class="sev-{{ $d->severity }}">{{ $useBn && $d->name_bn ? $d->name_bn : $d->name }}</strong>
                        <small>{{ $d->code }} · @lang($severities[$d->severity ?? ''] ?? ucfirst((string) $d->severity))</small>
                    </div>
                    @if (! $finished && $canTap)
                        <button type="button" class="btn btn-outline-secondary tap-btn" data-delta="-1" aria-label="@lang('One less')">−</button>
                    @endif
                    <span class="tap-qty" data-qty>{{ (int) ($found[$d->id] ?? 0) }}</span>
                    @if (! $finished && $canTap)
                        <button type="button" class="btn btn-primary tap-btn" data-delta="1" aria-label="@lang('One more')">+</button>
                    @endif
                </div>
            @empty
                <p class="text-muted text-center my-3">@lang('No defect list yet. Add defect codes under Quality first.')</p>
            @endforelse
        </div>
    </div>

    <div class="card floor-card mb-3">
        <div class="card-body">
            <h6 class="mb-2"><i class="bi bi-camera"></i> @lang('Photos')</h6>
            <div class="d-flex flex-wrap gap-2 mb-2">
                @foreach ($photos->filter->isImage() as $p)
                    <a href="{{ route('admin.attachment.download', $p->id) }}" target="_blank" rel="noopener">
                        <img src="{{ route('admin.attachment.download', $p->id) }}" alt="{{ $p->file_name }}" loading="lazy" style="width:84px;height:84px;object-fit:cover" class="rounded">
                    </a>
                @endforeach
            </div>
            @if ($canPhoto)
                <form action="{{ route('admin.attachment.store', ['inspection', $item->id]) }}" method="POST" enctype="multipart/form-data" class="d-grid gap-2">
                    @csrf
                    <input type="hidden" name="category" value="Photo">
                    <input type="file" name="files[]" accept="image/*" capture="environment" multiple required class="form-control" aria-label="@lang('Take a photo')">
                    <button class="btn btn-outline-primary big-btn"><i class="bi bi-upload"></i> @lang('Save Photos')</button>
                    <div class="form-text">@lang('up to') 10, {{ is_infinite($maxMb) ? '' : $maxMb . ' MB ' . __('each') }}</div>
                </form>
            @endif
        </div>
    </div>

    @if (! $finished && $canFinish && $plan)
        <form method="POST" action="{{ route('admin.quality.finishinspection', $item->id) }}" class="d-grid mb-4"
              onsubmit="return confirm('{{ __('Finish this inspection? The result is then fixed.') }}')">
            @csrf
            <button class="btn btn-success big-btn"><i class="bi bi-flag"></i> @lang('Finish Inspection')</button>
        </form>
    @endif
</div>
@endsection

@push('script')
<script>
(function () {
    var root = document.querySelector('[data-floor]');
    if (!root) return;
    var url = root.dataset.tapUrl, token = document.querySelector('meta[name="csrf-token"]').content;
    var errBox = root.querySelector('[data-error]'), busy = false;
    var words = { pass: @json(__('Within limits so far')), fail: @json(__('Over the limit')), net: @json(__('Not saved. Check the connection and tap again.')) };
    function showError(msg) { errBox.textContent = msg; errBox.classList.remove('d-none'); }
    root.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-delta]');
        if (!btn || busy) return;
        var row = btn.closest('[data-defect]');
        busy = true; btn.disabled = true;
        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ defect_code_id: row.dataset.defect, delta: parseInt(btn.dataset.delta, 10) })
        }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
          .then(function (res) {
            if (!res.ok) { showError(res.j.message || words.net); return; }
            errBox.classList.add('d-none');
            row.querySelector('[data-qty]').textContent = res.j.qty;
            Object.keys(res.j.counts).forEach(function (k) {
                var box = root.querySelector('[data-count="' + k + '"]');
                box.querySelector('.n').textContent = res.j.counts[k];
                var lim = box.dataset.limit;
                box.classList.toggle('is-over', lim !== '' && res.j.counts[k] > parseInt(lim, 10));
            });
            if (res.j.result) {
                root.querySelector('[data-verdict]').innerHTML = '<span class="badge bg-' + (res.j.result === 'pass' ? 'success' : 'danger') + '">' + words[res.j.result] + '</span>';
            }
            if (navigator.vibrate) navigator.vibrate(15);
          })
          .catch(function () { showError(words.net); })
          .finally(function () { busy = false; btn.disabled = false; });
    });
})();
</script>
@endpush
