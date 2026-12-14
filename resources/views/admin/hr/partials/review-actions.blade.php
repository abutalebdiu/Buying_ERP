{{-- A performance review's rating and the Finalise step (by another user). Expects $item (the review). --}}
@php use App\Support\Hr; $rating = Hr::rating($item->score); @endphp
<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-3">
            <span class="erp-icon"><i class="bi bi-star-half"></i></span>
            <div>
                <h5 class="erp-title">@lang('Result')</h5>
                <div class="erp-sub">{!! Hr::badge(Hr::REVIEW_STAGES, $item->stage) !!}
                    @if ($item->stage === 'final') @lang('Finalised :d by :n', ['d' => optional($item->finalised_at)->format('d M Y h:i A'), 'n' => optional($item->edituser)->name ?? '-']) @else @lang('A draft can still be changed. Another user finalises it.') @endif</div>
            </div>
        </div>
        @if ($item->stage === 'draft' && adminCan('admin.hrdesk.finalise'))
            <form method="POST" action="{{ route('admin.hrdesk.finalise', $item->id) }}" onsubmit="return confirm('@lang('Finalise this review? It cannot be changed after this.')')">@csrf
                <button class="btn btn-primary btn-sm"><i class="bi bi-lock"></i> @lang('Finalise')</button>
            </form>
        @endif
    </div>
    <div class="card-body">
        @foreach (['stage', 'score', 'comment'] as $f)
            @error($f)<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
        @endforeach
        <div class="d-flex align-items-center gap-4">
            <div><div class="fs-3 fw-semibold">{{ $item->score !== null ? rtrim(rtrim(number_format((float) $item->score, 2), '0'), '.') : '-' }}</div><div class="small text-muted">@lang('Score out of 100')</div></div>
            <div class="flex-grow-1">
                <div class="progress" style="height: .6rem" role="progressbar" aria-valuenow="{{ (float) $item->score }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar bg-{{ (float) $item->score >= 75 ? 'success' : ((float) $item->score >= 60 ? 'info' : ((float) $item->score >= 40 ? 'warning' : 'danger')) }}" style="width: {{ min(100, max(0, (float) $item->score)) }}%"></div>
                </div>
                <div class="small mt-1">{{ $rating ? __($rating) : __('No score yet') }}</div>
            </div>
        </div>
        <div class="small text-muted mt-3">@lang('Bands: 90+ Outstanding, 75+ Very good, 60+ Good, 40+ Needs improvement, below 40 Unsatisfactory.')</div>
    </div>
</div>
