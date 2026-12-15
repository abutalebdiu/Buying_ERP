{{--
    A shipment's state (design 7.9): what it carries against each order line, what is invoiced and
    packed, the EXP deadlines (D07: bank within 14 days of the B/L date, money home within 4 months),
    the document checklist, and the Ship / Cancel steps. Expects $item (the shipment).
--}}
@php
    use App\Support\Export;
    use App\Support\Sourcing;
    use Illuminate\Support\Facades\DB;

    $stage = $item->stage ?: 'draft';
    $t = Export::shipmentTotals($item->id);
    $currency = DB::table('shipment_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')->join('orders as o', 'o.id', '=', 'd.order_id')
        ->leftJoin('currencies as c', 'c.id', '=', 'o.currency_id')->where('l.shipment_id', $item->id)->value('c.code');
    $lines = DB::table('shipment_lines')->where('shipment_id', $item->id)->orderBy('id')->get()->map(function ($l) use ($item) {
        [$limit] = Sourcing::lineLimit((int) $l->order_detail_id);
        $l->label = Sourcing::lineLabel($l->order_detail_id);
        $l->all_shipped = Export::shippedQty((int) $l->order_detail_id);
        $l->limit = $limit;
        $l->invoiced = Export::invoicedQty($item->id, (int) $l->order_detail_id);
        $l->packed = Export::packedQty($item->id, (int) $l->order_detail_id);

        return $l;
    });
    [$submitDue, $moneyDue] = Export::expDueDates($item->id);
    $shippedOn = Export::shippedOn($item);
    $docs = Export::standardDocs($item);
    $listed = DB::table('doc_checklists')->whereNull('deleted_at')->where('shipment_id', $item->id)->get()->keyBy('doc_type');
    $allDocs = collect($docs)->merge($listed->keys())->unique()->values();
    $docsReady = $allDocs->filter(fn ($d) => Export::docInSystem($item, $d) || ! empty($listed[$d]?->ready_on))->count();
    $finalCi = DB::table('commercial_invoices')->whereNull('deleted_at')->where('shipment_id', $item->id)->where('stage', 'final')->exists();
    $hasExp = DB::table('exp_forms')->whereNull('deleted_at')->where('shipment_id', $item->id)->exists() || DB::table('export_declarations')->whereNull('deleted_at')->where('shipment_id', $item->id)->exists();
    $shipper = $item->shipped_by ? DB::table('admins')->where('id', $item->shipped_by)->value('name') : null;
    $cards = [
        ['Stage', $item->stage_label, $stage === 'draft' ? __('Add lines and the B/L, then ship') : ($stage === 'shipped' ? (($item->shipped_at ? \Carbon\Carbon::parse($item->shipped_at)->format('d M Y') : '') . ($shipper ? ' · ' . $shipper : '')) : $item->cancel_reason), $stage === 'shipped' ? 'bi-send-check' : ($stage === 'cancelled' ? 'bi-x-octagon' : 'bi-pencil-square'), Export::STAGE_COLORS[$stage]],
        ['Carries', Export::qty($t->qty) . ' ' . __('pcs'), __(':n order lines · :c cartons', ['n' => $t->lines, 'c' => number_format($t->cartons)]), 'bi-box-seam', 'primary'],
        ['FOB Value', ($currency ? $currency . ' ' : '') . Export::money($t->fob), __('Qty x buyer price'), 'bi-cash-stack', 'primary'],
        ['Documents', $docsReady . ' / ' . $allDocs->count(), $docsReady >= $allDocs->count() ? __('All ready') : __(':n still to come', ['n' => $allDocs->count() - $docsReady]), 'bi-folder-check', $docsReady >= $allDocs->count() ? 'success' : 'warning'],
    ];
@endphp

@include('admin.commercial.partials.cards')

<div class="card mt-3" id="shipment-summary">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-send"></i></span>
            <h6 class="erp-title mb-0">@lang('Shipment')</h6>
            {!! Export::stageBadge($stage) !!}
            @if ($item->business_model === 'agency')<span class="badge bg-light text-dark border">@lang('Factory exports, EXP is tracking only')</span>@endif
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($stage !== 'cancelled' && adminCan('admin.commercial.fillchecklist'))
                <form method="POST" action="{{ route('admin.commercial.fillchecklist', $item->id) }}">@csrf
                    <button class="btn btn-sm btn-outline-primary"><i class="bi bi-list-check"></i> @lang('Fill Checklist')</button>
                </form>
            @endif
            @if ($stage === 'draft' && $lines->isNotEmpty() && adminCan('admin.commercial.ship'))
                <form method="POST" action="{{ route('admin.commercial.ship', $item->id) }}"
                      onsubmit="return confirm('{{ __('Mark this shipment shipped? Its lines are then fixed and the EXP deadlines start from the B/L date.') }}')">@csrf
                    <button class="btn btn-sm btn-primary"><i class="bi bi-send-check"></i> @lang('Mark Shipped')</button>
                </form>
            @endif
            @if ($stage !== 'cancelled' && ! $finalCi && ! $hasExp && adminCan('admin.commercial.cancelshipment'))
                <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#shipmentCancel"><i class="bi bi-x-circle"></i> @lang('Cancel Shipment')</button>
            @endif
        </div>
    </div>
    <div class="card-body">
        @if ($stage !== 'cancelled' && ! $finalCi && ! $hasExp && adminCan('admin.commercial.cancelshipment'))
            <form method="POST" action="{{ route('admin.commercial.cancelshipment', $item->id) }}" class="collapse mb-3 {{ $errors->has('cancel_reason') ? 'show' : '' }}" id="shipmentCancel">@csrf
                <label class="form-label">@lang('Why is this shipment cancelled?') <span class="text-danger">*</span></label>
                <textarea name="cancel_reason" class="form-control @error('cancel_reason') is-invalid @enderror" rows="2" minlength="10" maxlength="500" required>{{ old('cancel_reason') }}</textarea>
                @error('cancel_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="small text-muted mt-1">@lang('Not possible once an invoice is final or an EXP form or bill of export is recorded.')</div>
                <button class="btn btn-sm btn-danger mt-2">@lang('Cancel Shipment')</button>
            </form>
        @endif

        <div class="row g-3 mb-3 small">
            <div class="col-6 col-md-3"><div class="text-muted">@lang('Shipped on (EXP clock)')</div><div class="fw-semibold">{{ $shippedOn ? $shippedOn->format('d M Y') : '-' }}</div><div class="text-muted">{{ $item->bl_date ? __('B/L date') : ($item->etd ? __('ETD, until the B/L date is in') : ($item->ex_factory_on ? __('Ex-factory, until the B/L date is in') : '')) }}</div></div>
            <div class="col-6 col-md-3"><div class="text-muted">@lang('EXP to bank by')</div><div class="fw-semibold">{{ $submitDue ? \Carbon\Carbon::parse($submitDue)->format('d M Y') : '-' }}</div><div class="text-muted">{{ __(':d days after shipping', ['d' => Export::expSubmitDays()]) }}</div></div>
            <div class="col-6 col-md-3"><div class="text-muted">@lang('Export money due by')</div><div class="fw-semibold">{{ $moneyDue ? \Carbon\Carbon::parse($moneyDue)->format('d M Y') : '-' }}</div><div class="text-muted">{{ __(':m months after shipping', ['m' => Export::realizationMonths()]) }}</div></div>
            <div class="col-6 col-md-3"><div class="text-muted">@lang('B/L or AWB')</div><div class="fw-semibold">{{ $item->bl_no ?: '-' }}</div><div class="text-muted">{{ collect([$item->vessel, $item->voyage])->filter()->implode(' / ') }}</div></div>
        </div>

        @if ($lines->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>@lang('Order line')</th><th class="text-end">@lang('On this shipment')</th><th class="text-end">@lang('Shipped in all')</th><th class="text-end">@lang('Invoiced')</th><th class="text-end">@lang('Packed')</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($lines as $l)
                        <tr>
                            <td>{{ $l->label }}</td>
                            <td class="text-end fw-semibold">{{ Export::qty($l->qty) }}</td>
                            <td class="text-end">{{ Export::qty($l->all_shipped) }} / {{ Export::qty($l->limit) }}</td>
                            <td class="text-end">{{ Export::qty($l->invoiced) }}</td>
                            <td class="text-end">{{ Export::qty($l->packed) }}</td>
                            <td>
                                @if ($l->invoiced + 0.0005 >= $l->qty && $l->packed + 0.0005 >= $l->qty)<span class="badge bg-success">@lang('Invoiced & packed')</span>
                                @elseif ($l->invoiced > 0 || $l->packed > 0)<span class="badge bg-warning text-dark">@lang('Part done')</span>
                                @else<span class="badge bg-secondary">@lang('No papers yet')</span>@endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-muted small">@lang('No order lines yet. Add them under Shipment Lines below.')</div>
        @endif

        @if ($allDocs->isNotEmpty())
            <div class="mt-3">
                <div class="small text-muted text-uppercase mb-1">@lang('Documents for the bank')</div>
                <div class="d-flex flex-wrap gap-1">
                    @foreach ($allDocs as $d)
                        @php($ready = Export::docInSystem($item, $d) || ! empty($listed[$d]?->ready_on))
                        <span class="badge {{ $ready ? 'bg-success' : 'bg-light text-dark border' }}"><i class="bi {{ $ready ? 'bi-check2' : 'bi-hourglass' }}"></i> {{ __(Export::DOC_TYPES[$d] ?? $d) }}</span>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
