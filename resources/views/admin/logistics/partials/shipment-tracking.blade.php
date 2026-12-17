{{--
    A shipment's logistics (design 7.10): the forwarder booking and cut-off, planned against actual
    departure and arrival, containers against what was booked, freight bills, and the tracking events
    from cargo receipt to delivery. Expects $item (the shipment).
--}}
@php
    use App\Support\Logistics;
    use Carbon\Carbon;
    use Illuminate\Support\Facades\DB;

    $stage = $item->stage ?: 'draft';
    $events = Logistics::events($item->id);
    [$state, $stateLabel, $stateDetail] = Logistics::state($item, $events);
    $booking = DB::table('bookings as b')->leftJoin('users as f', 'f.id', '=', 'b.forwarder_id')->whereNull('b.deleted_at')
        ->where('b.shipment_id', $item->id)->orderByDesc('b.id')->first(['b.*', DB::raw('coalesce(f.code, f.company_name, f.name) as forwarder')]);
    $departed = Logistics::eventAt($events, 'departed');
    $arrived = Logistics::eventAt($events, 'arrived');
    [$boxes, $loaded, $capacity] = Logistics::containers($item->id);
    [$bookedBoxes, $bookedTypes] = Logistics::booked($item->id);
    [$billed, $paid, $due, $bills] = Logistics::freight($item->id);
    $usesContainers = in_array($item->ship_mode, Logistics::CONTAINER_MODES, true);
    $open = $stage !== 'cancelled';
    $d = fn ($v) => $v ? Carbon::parse($v)->format('d M Y') : '-';
    $icons = [
        'cargo_received' => 'bi-box-arrow-in-down', 'stuffed' => 'bi-box-seam', 'gate_in' => 'bi-signpost-split', 'customs_cleared' => 'bi-shield-check',
        'loaded' => 'bi-arrow-up-square', 'departed' => 'bi-send', 'transshipment' => 'bi-arrow-left-right', 'arrived' => 'bi-geo-alt',
        'import_cleared' => 'bi-patch-check', 'delivered' => 'bi-house-check', 'delay' => 'bi-exclamation-triangle',
    ];
@endphp

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-airplane"></i></span>
            <h6 class="erp-title mb-0">@lang('Logistics & Tracking')</h6>
            {!! Logistics::stateBadge($state, $stateLabel) !!}
            @if ($stateDetail)<span class="small text-muted">{{ $stateDetail }}</span>@endif
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($open && adminCan('admin.shipmentevent.create'))
                <a href="{{ route('admin.shipmentevent.create', ['shipment_id' => $item->id]) }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-circle"></i> @lang('Log Event')</a>
            @endif
            @if ($open && adminCan('admin.booking.create'))
                <a href="{{ route('admin.booking.create', ['shipment_id' => $item->id, 'forwarder_id' => $item->forwarder_id]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-calendar-check"></i> @lang('Booking')</a>
            @endif
            @if ($open && $usesContainers && adminCan('admin.container.create'))
                <a href="{{ route('admin.container.create', ['shipment_id' => $item->id]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-box"></i> @lang('Container')</a>
            @endif
            @if (adminCan('admin.freightbill.create'))
                <a href="{{ route('admin.freightbill.create', ['shipment_id' => $item->id, 'vendor_id' => $item->forwarder_id]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-receipt"></i> @lang('Freight Bill')</a>
            @endif
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-3 small">
            <div class="col-6 col-md">
                <div class="text-muted">@lang('Booking')</div>
                <div class="fw-semibold">{{ $booking ? ($booking->booking_no . ' · ' . $booking->forwarder) : __('Not booked') }}</div>
                <div class="text-muted">{{ $booking?->cut_off ? __('Cut-off :d', ['d' => Carbon::parse($booking->cut_off)->format('d M Y H:i')]) : '' }}</div>
            </div>
            <div class="col-6 col-md">
                <div class="text-muted">@lang('Departure')</div>
                <div class="fw-semibold">{{ $departed ? $departed->format('d M Y') : $d($item->etd) }}</div>
                <div class="text-muted">{{ $departed ? __('Left; planned :d', ['d' => $d($item->etd)]) : __('Planned (ETD)') }}</div>
            </div>
            <div class="col-6 col-md">
                <div class="text-muted">@lang('Arrival')</div>
                <div class="fw-semibold {{ $state === 'late' ? 'text-danger' : '' }}">{{ $arrived ? $arrived->format('d M Y') : $d($item->eta) }}</div>
                <div class="text-muted">{{ $arrived ? __('Arrived; planned :d', ['d' => $d($item->eta)]) : __('Planned (ETA)') }}</div>
            </div>
            @if ($usesContainers)
                <div class="col-6 col-md">
                    <div class="text-muted">@lang('Containers')</div>
                    <div class="fw-semibold">{{ $bookedBoxes ? __(':n of :b booked', ['n' => $boxes, 'b' => $bookedBoxes]) : $boxes }}</div>
                    <div class="text-muted">{{ $boxes ? __(':l of :c CBM loaded', ['l' => rtrim(rtrim(number_format($loaded, 3), '0'), '.'), 'c' => $capacity]) : ($bookedTypes ?: __('None listed yet')) }}</div>
                </div>
            @endif
            <div class="col-6 col-md">
                <div class="text-muted">@lang('Freight & C&F')</div>
                <div class="fw-semibold">BDT {{ Logistics::money($billed) }}</div>
                <div class="text-muted">{{ $bills ? ($due > 0.004 ? __('BDT :a still to pay', ['a' => Logistics::money($due)]) : __('All paid')) : __('No bills yet') }}</div>
            </div>
        </div>

        <div class="small text-muted text-uppercase mb-2">@lang('Tracking')</div>
        @if ($events->isEmpty())
            <div class="text-muted small">@lang('No tracking events yet. Log the first one when the forwarder receives the cargo.')</div>
        @else
            <ul class="list-unstyled mb-0">
                @foreach ($events as $e)
                    <li class="d-flex gap-3 py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                        <span class="erp-icon erp-icon-sm {{ $e->event === 'delay' ? 'text-danger' : '' }}"><i class="bi {{ $icons[$e->event ?? ''] ?? 'bi-dot' }}"></i></span>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">{{ Logistics::eventLabel($e->event) }}@if ($e->location)<span class="fw-normal text-muted"> · {{ $e->location }}</span>@endif</div>
                            @if ($e->note)<div class="small text-muted">{{ $e->note }}</div>@endif
                        </div>
                        <div class="small text-muted text-nowrap">{{ Carbon::parse($e->happened_at)->format('d M Y H:i') }}</div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
