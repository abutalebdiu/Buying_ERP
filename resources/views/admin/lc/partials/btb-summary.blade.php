{{--
    A back-to-back LC (design 7.11): its master LC or contract, what the supplier has billed and the bank
    accepted, what is paid, and the next maturity. Bangladesh Bank: a BTB bill is paid on maturity even
    if the export money has not come. Expects $item (the BTB LC).
--}}
@php
    use App\Support\Export;
    use App\Support\Lc;
    use Carbon\Carbon;
    use Illuminate\Support\Facades\DB;

    $code = Export::currencyCode($item->currency_id);
    $master = $item->master_lc_id ? Lc::lc($item->master_lc_id) : null;
    $own = $master ? (bool) $master->is_own : (bool) $item->sales_contract_id;
    $accepted = Lc::btbAccepted($item->id);
    $paid = Lc::btbPaid($item->id);
    $next = DB::table('btb_acceptances')->where('btb_lc_id', $item->id)->whereNull('paid_on')->whereNotNull('maturity_on')->orderBy('maturity_on')->first();
    [$dueState, $dueLabel, $dueDetail] = $next ? Lc::dueState($next->maturity_on) : ['paid', __('Nothing due'), ''];
    $cards = [
        ['BTB Amount', $code . ' ' . Export::money($item->amount), __('BDT :a · margin :m', ['a' => Export::money($item->base_amount), 'm' => Export::money($item->margin_amount)]), 'bi-arrow-left-right', 'primary'],
        ['Bills Accepted', $code . ' ' . Export::money($accepted), __(':v not yet billed', ['v' => Export::money(max(0, (float) $item->amount - $accepted))]), 'bi-file-earmark-check', 'info'],
        ['Paid at Maturity', $code . ' ' . Export::money($paid), __(':v still to pay', ['v' => Export::money(max(0, $accepted - $paid))]), 'bi-check2-circle', 'success'],
        ['Next Maturity', $next ? Carbon::parse($next->maturity_on)->format('d M Y') : '-', $next ? $dueLabel . ' · ' . $code . ' ' . Export::money($next->amount) : __('No bill waiting'), 'bi-calendar-event', Lc::STATE_COLORS[$dueState] ?? 'secondary'],
    ];
@endphp

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-arrow-left-right"></i></span>
            <h6 class="erp-title mb-0">@lang('BTB Position')</h6>
            @if ($own)
                @if (Lc::bondedExporter())
                    <span class="badge bg-primary">@lang('Ours · bonded exporter')</span>
                @else
                    <span class="badge bg-secondary">@lang('Ours · bonded exporter now off: no new BTB')</span>
                @endif
            @else
                <span class="badge bg-light text-dark border">@lang('Factory\'s BTB · tracking only')</span>
            @endif
            <span class="small text-muted">{{ $master ? __('Master LC :n', ['n' => $master->lc_no]) : __('Against a sales contract') }}{{ $item->usance_days ? ' · ' . __(':n days usance', ['n' => $item->usance_days]) : ' · ' . __('At sight') }}</span>
        </div>
        @if (adminCan('admin.btbacceptance.create') && $accepted < (float) $item->amount)
            <a href="{{ route('admin.btbacceptance.create', ['btb_lc_id' => $item->id]) }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-circle"></i> @lang('Supplier Bill')</a>
        @endif
    </div>
    <div class="card-body pt-0">
        @include('admin.commercial.partials.cards')
    </div>
</div>
