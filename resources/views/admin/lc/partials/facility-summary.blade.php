{{--
    A bank limit (design 7.11): how much of it the loans use now (amount less what export proceeds
    adjusted), what is free, and when it ends. Expects $item (the facility).
--}}
@php
    use App\Support\Export;
    use App\Support\Lc;
    use Carbon\Carbon;

    $used = Lc::facilityUsed($item->id);
    $limit = (float) $item->base_amount;
    $free = max(0, $limit - $used);
    $until = $item->valid_until ? Carbon::parse($item->valid_until) : null;
    $ended = $until && $until->lt(now()->startOfDay());
    $cards = [
        ['Limit', Export::currencyCode($item->currency_id) . ' ' . Export::money($item->limit_amount), __('BDT :a', ['a' => Export::money($limit)]), 'bi-bank2', 'primary'],
        ['Outstanding', 'BDT ' . Export::money($used), $limit > 0 ? __(':p% of the limit', ['p' => round($used / $limit * 100)]) : '', 'bi-cash-stack', $used > 0 ? 'warning' : 'secondary'],
        ['Free to Use', 'BDT ' . Export::money($free), in_array($item->facility_type, Lc::LOAN_FACILITIES, true) ? __('For packing credit or EDF loans') : __('Recorded for reference'), 'bi-check2-circle', 'success'],
        ['Valid Until', $until ? $until->format('d M Y') : '-', $ended ? __('Ended') : ($until ? __(':n days left', ['n' => (int) now()->startOfDay()->diffInDays($until)]) : ''), 'bi-calendar-event', $ended ? 'danger' : 'info'],
    ];
@endphp

<div class="mt-2">
    @include('admin.commercial.partials.cards')
</div>
