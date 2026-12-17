{{--
    A trip's stage and steps: approve (another user), reject or cancel with a reason, and settle after the
    trip with the actual cost. Expects $item (the travel request).
--}}
@php
    use App\Support\Hr;
    $bal = Hr::tripBalance((object) $item->getAttributes());
    $over = $item->stage === 'approved' && $item->to_on && $item->to_on->lt(today());
    $cards = [
        ['Stage', Hr::label(Hr::TRAVEL_STAGES, $item->stage), $item->approved_at ? __('Approved :d by :n', ['d' => $item->approved_at->format('d M Y'), 'n' => optional($item->approvedBy)->name ?? '-']) : ($item->reject_reason ?: __('Entered by :n', ['n' => optional($item->entryuser)->name ?? '-'])), 'bi-flag', Hr::BADGES[$item->stage ?? ''] ?? 'secondary'],
        ['Days', $item->from_on && $item->to_on ? (int) $item->from_on->diffInDays($item->to_on) + 1 : '-', $item->from_on ? $item->from_on->format('d M') . ' - ' . optional($item->to_on)->format('d M Y') : '', 'bi-calendar-range', 'info'],
        ['Advance (BDT)', number_format((float) $item->advance, 2), __('Estimated cost :e', ['e' => number_format((float) $item->estimated_cost, 2)]), 'bi-cash', 'primary'],
        ['Balance (BDT)', $bal === null ? '-' : number_format(abs($bal), 2), $bal === null ? ($over ? __('Trip is over: settle it') : __('After settlement')) : ($bal > 0 ? __('To pay the employee') : ($bal < 0 ? __('Employee returns this') : __('Advance covered it'))), 'bi-arrow-left-right', $bal === null ? ($over ? 'danger' : 'secondary') : ($bal == 0 ? 'success' : 'warning')],
    ];
@endphp
<div class="mt-3">@include('admin.commercial.partials.cards')</div>

@if (in_array($item->stage, ['pending', 'approved'], true))
    <div class="card mt-3">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3">
                <span class="erp-icon"><i class="bi bi-check2-square"></i></span>
                <div>
                    <h5 class="erp-title">@lang('Trip Steps')</h5>
                    <div class="erp-sub">{{ $item->stage === 'pending' ? __('Another user approves. Papers, other trips and leave are checked again on approval.') : __('Settle after the trip with what it actually cost.') }}</div>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if ($item->stage === 'pending' && adminCan('admin.hrdesk.tripapprove'))
                    <form method="POST" action="{{ route('admin.hrdesk.tripapprove', $item->id) }}">@csrf<button class="btn btn-success btn-sm"><i class="bi bi-check2-circle"></i> @lang('Approve')</button></form>
                @endif
                @if ($item->stage === 'pending' && adminCan('admin.hrdesk.tripreject'))
                    <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="collapse" data-bs-target="#tripReject"><i class="bi bi-x-circle"></i> @lang('Reject')</button>
                @endif
                @if (adminCan('admin.hrdesk.tripcancel'))
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#tripCancel"><i class="bi bi-slash-circle"></i> @lang('Cancel Trip')</button>
                @endif
            </div>
        </div>
        <div class="card-body">
            @foreach (['stage', 'employee_id', 'vehicle_id'] as $f)
                @error($f)<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
            @endforeach
            @php $which = old('trip_action'); @endphp
            @foreach (['reject' => ['tripReject', 'admin.hrdesk.tripreject', __('Why is this trip rejected?'), __('Reject Trip'), 'danger'], 'cancel' => ['tripCancel', 'admin.hrdesk.tripcancel', __('Why is this trip cancelled?'), __('Cancel Trip'), 'secondary']] as $act => [$id, $route, $q, $btn, $colour])
                @if (adminCan($route) && ($act === 'cancel' || $item->stage === 'pending'))
                    <form method="POST" action="{{ route($route, $item->id) }}" id="{{ $id }}" class="collapse mb-3 {{ $which === $act ? 'show' : '' }}">@csrf
                        <input type="hidden" name="trip_action" value="{{ $act }}">
                        <label class="form-label small">{{ $q }} <span class="text-danger">*</span></label>
                        <textarea name="reason" rows="2" minlength="5" maxlength="191" required class="form-control form-control-sm {{ $which === $act && $errors->has('reason') ? 'is-invalid' : '' }}">{{ $which === $act ? old('reason') : '' }}</textarea>
                        @if ($which === $act) @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
                        <button class="btn btn-{{ $colour }} btn-sm mt-2">{{ $btn }}</button>
                    </form>
                @endif
            @endforeach
            @if ($item->stage === 'approved' && adminCan('admin.hrdesk.tripsettle'))
                <form method="POST" action="{{ route('admin.hrdesk.tripsettle', $item->id) }}" class="row g-2 align-items-end">@csrf
                    <div class="col-md-4">
                        <label class="form-label small mb-1" for="actual_cost">@lang('Actual Cost (BDT)') <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" id="actual_cost" name="actual_cost" required value="{{ old('actual_cost') }}" class="form-control form-control-sm @error('actual_cost') is-invalid @enderror">
                        @error('actual_cost')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1" for="settled_on">@lang('Settled On') <span class="text-danger">*</span></label>
                        <input type="date" id="settled_on" name="settled_on" required min="{{ optional($item->to_on)->toDateString() }}" max="{{ now()->toDateString() }}" value="{{ old('settled_on', now()->toDateString()) }}" class="form-control form-control-sm @error('settled_on') is-invalid @enderror">
                        @error('settled_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4"><button class="btn btn-primary btn-sm w-100" @disabled($item->to_on && $item->to_on->gt(today()))><i class="bi bi-receipt"></i> @lang('Settle Trip')</button></div>
                    @if ($item->to_on && $item->to_on->gt(today()))<div class="col-12 small text-muted">@lang('The trip ends on :d; settle it after that.', ['d' => $item->to_on->format('d M Y')])</div>@endif
                    <div class="col-12 small text-muted">@lang('Pay the advance and the balance through the Salary Advance and Expense screens; this records the trip only.')</div>
                </form>
            @endif
        </div>
    </div>
@endif
