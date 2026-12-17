{{--
    An export LC (design 7.11, D08): its terms after accepted amendments (UCP 600 art. 10), what is on it
    and drawn under it against the limit with tolerance (art. 30), the back-to-back LCs against the
    Bangladesh Bank limit on net FOB, and packing credit. An own LC is the company's and later goes to
    the books; a factory's LC is kept for tracking only. Expects $item (the LC).
--}}
@php
    use App\Support\Export;
    use App\Support\Lc;
    use Carbon\Carbon;

    $t = Lc::terms($item);
    $code = Export::currencyCode($item->currency_id);
    $limit = Lc::limit($item, $t['amount']);
    $orders = Lc::ordersOnLc($item->id);
    $drawn = Lc::drawn($item->id);
    $btbUsed = Lc::btbUsed($item->id);
    $btbMax = Lc::btbEntitlement($item, $t['amount']);
    $loans = Lc::loansOnLc($item->id);
    [$state, $stateLabel, $stateDetail] = Lc::state($item);
    $own = (bool) $item->is_own;
    $bonded = Lc::bondedExporter();
    $btbPct = rtrim(rtrim(number_format(Lc::btbMaxPct(), 2), '0'), '.');
    $d = fn ($v) => $v ? Carbon::parse($v)->format('d M Y') : '-';
    $pct = fn ($a, $b) => $b > 0 ? min(100, round($a / $b * 100)) : 0;
    $open = ! in_array($state, ['expired', 'drawn'], true);
    $cards = [
        ['LC Amount', $code . ' ' . Export::money($t['amount']), $t['amend_no'] ? __('After amendment :n', ['n' => $t['amend_no']]) : __('Up to :l with :p% tolerance', ['l' => Export::money($limit), 'p' => rtrim(rtrim(number_format((float) $item->tolerance_pct, 2), '0'), '.')]), 'bi-bank', 'primary'],
        ['Orders on LC', $code . ' ' . Export::money($orders), __(':p% of the limit', ['p' => $pct($orders, $limit)]), 'bi-bag-check', $orders > $limit ? 'danger' : 'info'],
        ['Drawn (to Bank)', $code . ' ' . Export::money($drawn), __(':v left to draw', ['v' => Export::money(max(0, $limit - $drawn))]), 'bi-send-check', $drawn > 0 ? 'success' : 'secondary'],
        ($own && ! $bonded)
            ? ['BTB LCs', 'BDT ' . Export::money($btbUsed), __('Bonded exporter is off: no new BTB LC on this LC. When on, BDT :m (:p% of net FOB).', ['m' => Export::money($btbMax), 'p' => $btbPct]), 'bi-arrow-left-right', 'secondary']
            : ['BTB LCs', 'BDT ' . Export::money($btbUsed), __('of BDT :m allowed (:p% of net FOB)', ['m' => Export::money($btbMax), 'p' => $btbPct]), 'bi-arrow-left-right', $btbUsed > $btbMax ? 'danger' : 'warning'],
    ];
@endphp

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-bank"></i></span>
            <h6 class="erp-title mb-0">@lang('LC Position')</h6>
            {!! Lc::badge($state, $stateLabel) !!}
            @if ($stateDetail)<span class="small text-muted">{{ $stateDetail }}</span>@endif
            @if ($own)
                <span class="badge bg-primary">@lang('Own LC · in our books')</span>
            @else
                <span class="badge bg-light text-dark border">@lang('Factory LC · tracking only')</span>
            @endif
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($open && adminCan('admin.lcorder.create'))
                <a href="{{ route('admin.lcorder.create', ['lc_id' => $item->id]) }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-circle"></i> @lang('Order')</a>
            @endif
            @if (adminCan('admin.lcamendment.create'))
                <a href="{{ route('admin.lcamendment.create', ['lc_id' => $item->id]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil-square"></i> @lang('Amendment')</a>
            @endif
            @if ($open && adminCan('admin.btblc.create') && (! $own || Lc::bondedExporter()))
                <a href="{{ route('admin.btblc.create', ['master_lc_id' => $item->id, 'supplier_id' => $own ? null : $item->beneficiary_id]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-arrow-left-right"></i> @lang('BTB LC')</a>
            @endif
            @if (adminCan('admin.lcdocumentsubmission.create'))
                <a href="{{ route('admin.lcdocumentsubmission.create', ['lc_id' => $item->id, 'account_id' => $item->account_id]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-send"></i> @lang('Documents to Bank')</a>
            @endif
            @if ($open && $own && Lc::bondedExporter() && adminCan('admin.exportloan.create'))
                <a href="{{ route('admin.exportloan.create', ['lc_id' => $item->id, 'currency_id' => $item->currency_id, 'exchange_rate' => $item->exchange_rate]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-cash-coin"></i> @lang('Packing Credit')</a>
            @endif
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3 small">
            <div class="col-6 col-md">
                <div class="text-muted">@lang('Last Shipment')</div>
                <div class="fw-semibold">{{ $d($t['last_ship_on']) }}</div>
                <div class="text-muted">{{ $item->partial_allowed ? __('Partial shipment allowed') : __('No partial shipment') }}</div>
            </div>
            <div class="col-6 col-md">
                <div class="text-muted">@lang('Expiry')</div>
                <div class="fw-semibold {{ $state === 'expired' ? 'text-danger' : ($state === 'expiring' ? 'text-warning' : '') }}">{{ $d($t['expires_on']) }}</div>
                <div class="text-muted">{{ __('Present within :n days of shipment', ['n' => $item->presentation_days ?: Lc::presentationDays()]) }}</div>
            </div>
            <div class="col-6 col-md">
                <div class="text-muted">@lang('Payment')</div>
                <div class="fw-semibold">{{ __(Lc::TYPES[$item->lc_type ?? ''] ?? (string) $item->lc_type) }}</div>
                <div class="text-muted">{{ $item->usance_days ? __(':n days usance', ['n' => $item->usance_days]) : __('Paid on presentation') }}</div>
            </div>
            <div class="col-6 col-md">
                <div class="text-muted">@lang('Net FOB')</div>
                <div class="fw-semibold">{{ $code }} {{ Export::money(Lc::netFob($item, $t['amount'])) }}</div>
                <div class="text-muted">@lang('LC value less freight, insurance, commission')</div>
            </div>
            @if ($own)
                <div class="col-6 col-md">
                    <div class="text-muted">@lang('Packing Credit')</div>
                    <div class="fw-semibold">BDT {{ Export::money($loans) }}</div>
                    <div class="text-muted">{{ $bonded ? __('Against this LC') : __('Off: not a bonded exporter') }}</div>
                </div>
            @endif
        </div>
        @include('admin.commercial.partials.cards')
        @if ($own && ! $bonded)
            <div class="alert alert-light border small mt-3 mb-0"><i class="bi bi-info-circle"></i>
                @lang('Bonded exporter is off in LC Desk, so no new BTB LC or packing credit is taken on this LC. Ones already recorded stay. Turn it on in LC Desk > Banking Rules if the company has a bonded warehouse licence.')
                <div class="text-muted mt-1">বন্ডেড এক্সপোর্টার সেটিং বন্ধ: এই LC-তে নতুন BTB LC বা প্যাকিং ক্রেডিট নেওয়া যাবে না। বন্ডেড ওয়্যারহাউস লাইসেন্স থাকলে LC Desk-এর Banking Rules থেকে চালু করুন।</div>
                @if (adminCan('admin.lc.desk'))<a href="{{ route('admin.lc.desk') }}#banking-rules" class="d-inline-block mt-1">@lang('Open Banking Rules')</a>@endif
            </div>
        @endif
        @unless ($own)
            <div class="alert alert-light border small mt-3 mb-0"><i class="bi bi-info-circle"></i>
                @lang('This LC is the factory\'s. It is kept here to follow shipments, documents and the factory\'s BTB LCs; nothing on it goes to our books.')</div>
        @endunless
    </div>
</div>
