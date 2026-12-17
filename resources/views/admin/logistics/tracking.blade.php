@extends('admin.layouts.app', ['title' => 'Shipment Tracking'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        use App\Support\Logistics;
        use App\Support\OrderMerch;
        use Carbon\Carbon;
        $cards = [
            ['Waiting to Ship', number_format($totals->booked), $totals->cutoffs ? __(':n cut-offs in the next 3 days', ['n' => $totals->cutoffs]) : ($totals->not_booked ? __(':n not booked yet', ['n' => $totals->not_booked]) : __('All booked')), 'bi-calendar-check', $totals->cutoffs ? 'warning' : ($totals->not_booked ? 'info' : 'success')],
            ['On the Way', number_format($totals->moving), $totals->arriving ? __(':n arriving within 7 days', ['n' => $totals->arriving]) : __('None arriving this week'), 'bi-send', 'primary'],
            ['Late', number_format($totals->late), $totals->late ? __('ETA passed, no arrival logged') : __('Nothing late'), 'bi-exclamation-octagon', $totals->late ? 'danger' : 'success'],
            ['Freight to Pay', 'BDT ' . Logistics::money($totals->freight_due), $totals->freight_late ? __(':n bills past due', ['n' => $totals->freight_late]) : __('No bill past due'), 'bi-receipt', $totals->freight_late ? 'danger' : ($totals->freight_due > 0.004 ? 'warning' : 'success')],
        ];
        $d = fn ($v) => $v ? Carbon::parse($v)->format('d M') : '-';
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.commercial.partials.cards')

        <div class="card mt-3">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-airplane"></i></span>
                    <div>
                        <h5 class="erp-title">@lang('Shipment Tracking')</h5>
                        <div class="erp-sub">@lang('Planned dates against what the tracking events show. Late first, then by arrival.')</div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @if (adminCan('admin.shipmentevent.create'))<a href="{{ route('admin.shipmentevent.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> @lang('Log Event')</a>@endif
                    @if (adminCan('admin.booking.create'))<a href="{{ route('admin.booking.create') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-calendar-check"></i> @lang('New Booking')</a>@endif
                    @if (adminCan('admin.freightbill.create'))<a href="{{ route('admin.freightbill.create') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-receipt"></i> @lang('Freight Bill')</a>@endif
                </div>
            </div>
            <div class="card-body">
                <ul class="nav nav-pills gap-1 mb-3 small">
                    @foreach ($filters as $key => $label)
                        <li class="nav-item"><a class="nav-link py-1 px-3 {{ $filter === $key ? 'active' : '' }}" href="{{ route('admin.logistics.tracking', $key === 'all' ? [] : ['state' => $key]) }}">{{ __($label) }}</a></li>
                    @endforeach
                </ul>
                @if ($shown->isEmpty())
                    <div class="text-muted small">@lang('No shipment here.')</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                            <tr>
                                <th>@lang('Shipment')</th><th>@lang('Buyer')</th><th>@lang('Route')</th><th>@lang('Vessel / Flight')</th>
                                <th>@lang('ETD')</th><th>@lang('ETA')</th><th>@lang('Last Event')</th><th>@lang('Status')</th><th class="text-end">@lang('Freight (BDT)')</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($shown as $s)
                                <tr>
                                    <td>
                                        @if (adminCan('admin.shipment.show'))<a href="{{ route('admin.shipment.show', $s->id) }}" class="fw-semibold">{{ $s->code }}</a>@else<span class="fw-semibold">{{ $s->code }}</span>@endif
                                        <div class="small text-muted">{{ __(OrderMerch::SHIP_MODES[$s->ship_mode ?? ''] ?? (string) $s->ship_mode) }}@if ($s->forwarder) · {{ $s->forwarder }}@endif</div>
                                    </td>
                                    <td>{{ $s->buyer }}</td>
                                    <td class="text-nowrap">{{ $s->from_port ?: '-' }} <i class="bi bi-arrow-right small text-muted"></i> {{ $s->to_port ?: '-' }}</td>
                                    <td>{{ $s->vessel ?: '-' }}@if ($s->voyage)<div class="small text-muted">{{ $s->voyage }}</div>@endif</td>
                                    <td class="text-nowrap">
                                        {{ $s->departed ? $s->departed->format('d M') : $d($s->etd) }}
                                        <div class="small text-muted">{{ $s->departed ? __('left') : __('planned') }}</div>
                                    </td>
                                    <td class="text-nowrap">
                                        <span class="{{ $s->state === 'late' ? 'text-danger fw-semibold' : '' }}">{{ $s->arrived ? $s->arrived->format('d M') : $d($s->eta) }}</span>
                                        <div class="small text-muted">{{ $s->arrived ? __('arrived') : __('planned') }}</div>
                                    </td>
                                    <td class="small">
                                        @if ($s->last)
                                            {{ Logistics::eventLabel($s->last->event) }}@if ($s->last->location) · {{ $s->last->location }}@endif
                                            <div class="text-muted">{{ Carbon::parse($s->last->happened_at)->format('d M Y H:i') }}</div>
                                        @elseif ($s->booking)
                                            {{ __('Booked :no', ['no' => $s->booking->booking_no]) }}
                                            @if ($s->booking->cut_off)<div class="text-muted">{{ __('Cut-off :d', ['d' => Carbon::parse($s->booking->cut_off)->format('d M H:i')]) }}</div>@endif
                                        @else
                                            <span class="text-muted">@lang('Nothing logged')</span>
                                        @endif
                                    </td>
                                    <td>{!! Logistics::stateBadge($s->state, $s->state_label) !!}<div class="small text-muted">{{ $s->state_detail }}</div></td>
                                    <td class="text-end">{{ $s->freight > 0 ? Logistics::money($s->freight) : '-' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
