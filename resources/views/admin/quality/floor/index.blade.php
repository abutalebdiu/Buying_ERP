@extends('admin.layouts.app', ['title' => 'On the Floor'])
@include('admin.quality.floor._style')
@section('panel')
<div class="floor">
    <div class="d-grid gap-2 mb-3">
        @if (adminCan('admin.inspection.create'))
            <a href="{{ route('admin.inspection.create') }}" class="btn btn-primary big-btn"><i class="bi bi-plus-circle"></i> @lang('Start an Inspection')</a>
        @endif
        @if (adminCan('admin.floor.production'))
            <a href="{{ route('admin.floor.production') }}" class="btn btn-outline-primary big-btn"><i class="bi bi-gear"></i> @lang('Report Production')</a>
        @endif
    </div>

    <h6 class="mb-2">@lang('Inspections in progress')</h6>
    @forelse ($open as $i)
        <a href="{{ route('admin.floor.inspection', $i->id) }}" class="card floor-card mb-2 text-decoration-none">
            <div class="card-body py-2 d-flex justify-content-between align-items-center gap-2">
                <div>
                    <strong>{{ $i->code }}</strong> · {{ __($types[$i->type ?? ''] ?? $i->type) }}
                    <div class="small text-muted">{{ $i->oid }} · {{ $i->factory }} · {{ \Carbon\Carbon::parse($i->inspected_on)->format('d M') }}</div>
                    @if (! $i->aql_plan_id || (float) $i->lot_qty < 1)
                        <div class="small text-warning">@lang('Needs an AQL plan and lot qty before it can be finished')</div>
                    @endif
                </div>
                <div class="text-end small text-nowrap">
                    <span class="sev-critical">C {{ (int) $i->critical }}</span> ·
                    <span class="sev-major">M {{ (int) $i->major }}</span> ·
                    <span>m {{ (int) $i->minor }}</span>
                    <div><i class="bi bi-chevron-right"></i></div>
                </div>
            </div>
        </a>
    @empty
        <div class="card floor-card"><div class="card-body text-center text-muted">@lang('No inspection in progress.')</div></div>
    @endforelse

    @if ($done->isNotEmpty())
        <h6 class="mt-4 mb-2">@lang('Recently finished')</h6>
        <div class="card floor-card">
            <ul class="list-group list-group-flush">
                @foreach ($done as $d)
                    <li class="list-group-item d-flex justify-content-between">
                        <a href="{{ route('admin.inspection.show', $d->id) }}">{{ $d->code }}</a>
                        <span class="small">{{ $d->oid }} · <span class="badge bg-{{ $d->result === 'pass' ? 'success' : 'danger' }}">{{ $d->result === 'pass' ? __('Passed') : __('Failed') }}</span></span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
@endsection
