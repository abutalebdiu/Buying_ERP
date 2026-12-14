{{-- A vehicle's papers and how long each has left, and its trips. Expects $item (the vehicle). --}}
@php
    use App\Support\Hr;
    use Illuminate\Support\Facades\DB;
    $soon = Hr::alertDays();
    $papers = ['fitness_expires_on' => ['Fitness', 'bi-clipboard-check'], 'tax_token_expires_on' => ['Tax Token', 'bi-receipt'], 'insurance_expires_on' => ['Insurance', 'bi-shield-check'], 'route_permit_expires_on' => ['Route Permit', 'bi-signpost-split']];
    $cards = [];
    foreach ($papers as $col => [$label, $icon]) {
        $d = $item->$col;
        $left = $d ? (int) today()->diffInDays($d, false) : null;
        $cards[] = [$label, $d ? $d->format('d M Y') : '-', $d === null ? __('Not entered') : ($left < 0 ? __('Expired :n days ago', ['n' => -$left]) : __(':n days left', ['n' => $left])), $icon, $d === null ? 'secondary' : ($left < 0 ? 'danger' : ($left <= $soon ? 'warning' : 'success'))];
    }
    $trips = DB::table('travel_requests as t')->join('employees as e', 'e.id', '=', 't.employee_id')->whereNull('t.deleted_at')
        ->where('t.vehicle_id', $item->id)->orderByDesc('t.from_on')->limit(10)->get(['t.id', 't.code', 't.from_on', 't.to_on', 't.destination', 't.stage', 'e.name']);
@endphp
<div class="mt-3">@include('admin.commercial.partials.cards')</div>

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-3">
            <span class="erp-icon"><i class="bi bi-signpost"></i></span>
            <div>
                <h5 class="erp-title">@lang('Trips on This Vehicle')</h5>
                <div class="erp-sub">@lang('The latest 10. A trip can book the vehicle only while its papers are valid to the last day of the trip.')</div>
            </div>
        </div>
        @if (adminCan('admin.travelrequest.create') && $item->status === 'Active')
            <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.travelrequest.create', ['vehicle_id' => $item->id, 'travel_mode' => 'office_vehicle']) }}"><i class="bi bi-plus-lg"></i> @lang('Add Trip')</a>
        @endif
    </div>
    <div class="card-body">
        @if ($trips->isEmpty())
            <p class="text-muted mb-0">@lang('No trips yet.')</p>
        @else
            <table class="table table-sm align-middle small mb-0">
                <tbody>
                @foreach ($trips as $t)
                    <tr>
                        <td class="text-start"><a href="{{ route('admin.travelrequest.show', $t->id) }}">{{ $t->code }}</a> {{ $t->name }}</td>
                        <td class="text-start">{{ $t->destination }}</td>
                        <td class="text-nowrap text-start">{{ \Carbon\Carbon::parse($t->from_on)->format('d M') }} - {{ \Carbon\Carbon::parse($t->to_on)->format('d M Y') }}</td>
                        <td class="text-start">{!! Hr::badge(Hr::TRAVEL_STAGES, $t->stage) !!}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
