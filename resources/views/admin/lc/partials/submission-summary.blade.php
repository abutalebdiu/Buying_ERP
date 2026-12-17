{{--
    Documents handed to the bank under an export LC (design 7.11): the bank examines them within five
    banking days (UCP 600 art. 14 b), discrepancies the system found (late shipment, late presentation,
    expiry, amount over the LC) and the maturity. Expects $item (the submission).
--}}
@php
    use App\Support\Export;
    use App\Support\Lc;
    use Carbon\Carbon;
    use Illuminate\Support\Facades\DB;

    $code = Export::currencyCode($item->currency_id);
    $lc = Lc::lc($item->lc_id);
    $open = DB::table('discrepancies')->where('lc_document_submission_id', $item->id)->whereNull('resolved_on')->get();
    $fees = (float) DB::table('discrepancies')->where('lc_document_submission_id', $item->id)->sum('fee');
    $reply = $item->submitted_on ? Lc::addBankingDays($item->submitted_on, 5) : null;
    [$dueState, $dueLabel] = $item->accepted_on ? Lc::dueState($item->maturity_on) : ['waiting', __('Waiting for acceptance')];
    $cards = [
        ['Bill Amount', $code . ' ' . Export::money($item->amount), __('BDT :a', ['a' => Export::money($item->base_amount)]), 'bi-send-check', 'primary'],
        ['Bank to Reply By', $reply ? $reply->format('d M Y') : '-', $item->accepted_on ? __('Accepted :d', ['d' => Carbon::parse($item->accepted_on)->format('d M Y')]) : __('5 banking days (UCP 600 art. 14 b)'), 'bi-hourglass-split', $item->accepted_on ? 'success' : ($reply && $reply->lt(now()->startOfDay()) ? 'danger' : 'warning')],
        ['Discrepancies', (string) $open->count(), $open->count() ? __('Open; fees :f', ['f' => Export::money($fees)]) : __('None open'), 'bi-exclamation-triangle', $open->count() ? 'danger' : 'success'],
        ['Maturity', $item->maturity_on ? Carbon::parse($item->maturity_on)->format('d M Y') : '-', $dueLabel, 'bi-calendar-event', Lc::STATE_COLORS[$dueState] ?? 'secondary'],
    ];
@endphp

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-send"></i></span>
            <h6 class="erp-title mb-0">@lang('With the Bank')</h6>
            <span class="small text-muted">{{ $lc ? __('LC :n', ['n' => $lc->lc_no]) : '' }}</span>
        </div>
        @if (adminCan('admin.discrepancy.create'))
            <a href="{{ route('admin.discrepancy.create', ['lc_document_submission_id' => $item->id, 'kind' => 'other']) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-circle"></i> @lang('Discrepancy')</a>
        @endif
    </div>
    <div class="card-body pt-0">
        @include('admin.commercial.partials.cards')
        @if ($open->count())
            <div class="alert alert-danger small mt-3 mb-0">
                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon"></i> @lang('The bank may refuse these documents or charge a fee until the buyer accepts the discrepancies:')</div>
                <ul class="mb-0 ps-3">
                    @foreach ($open as $x)
                        <li>{{ __(Lc::DISCREPANCY_KINDS[$x->kind ?? ''] ?? 'Other') }}: {{ $x->description }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>
