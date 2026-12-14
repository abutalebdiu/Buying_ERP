{{--
    A commercial invoice's state: total against what the shipment carries, the EXP made from it and
    the Finalize / Print steps. Expects $item (the invoice).
--}}
@php
    use App\Support\Export;
    use Illuminate\Support\Facades\DB;

    $stage = $item->stage ?: 'draft';
    $shipment = DB::table('shipments')->where('id', $item->shipment_id)->first();
    $t = $shipment ? Export::shipmentTotals($shipment->id) : null;
    $lines = DB::table('ci_lines')->where('commercial_invoice_id', $item->id)->get();
    $currency = Export::currencyCode($item->currency_id);
    $exp = DB::table('exp_forms')->whereNull('deleted_at')->where('commercial_invoice_id', $item->id)->first();
    $finalizer = $item->finalized_by ? DB::table('admins')->where('id', $item->finalized_by)->value('name') : null;
    $realized = Export::realized($item->id);
    $cards = [
        ['Stage', $item->stage_label, $stage === 'final' ? (($item->finalized_at ? \Carbon\Carbon::parse($item->finalized_at)->format('d M Y') : '') . ($finalizer ? ' · ' . $finalizer : '')) : __('Add lines, then make final'), $stage === 'final' ? 'bi-patch-check' : 'bi-pencil-square', Export::STAGE_COLORS[$stage]],
        ['Invoice Total', $currency . ' ' . Export::money($item->total), __('BDT :v', ['v' => Export::money($item->base_total)]), 'bi-receipt', 'primary'],
        ['Qty Invoiced', Export::qty($lines->sum('qty')) . ' ' . __('pcs'), $t ? __('of :q pcs on the shipment', ['q' => Export::qty($t->qty)]) : '', 'bi-box-seam', 'primary'],
        ['EXP', $exp ? ($exp->exp_no ?: __('Recorded')) : __('Not yet'), $exp ? Export::expState($exp)[1] : ($stage === 'final' ? __('Record the EXP form next') : __('Needs a final invoice')), 'bi-bank', $exp ? Export::expState($exp)[2] : 'secondary'],
    ];
@endphp

@include('admin.commercial.partials.cards')

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-receipt"></i></span>
            <h6 class="erp-title mb-0">@lang('Commercial Invoice')</h6>
            {!! Export::stageBadge($stage) !!}
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if (adminCan('admin.commercial.printci'))
                <a href="{{ route('admin.commercial.printci', $item->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> @lang('Print')</a>
            @endif
            @if ($shipment && adminCan('admin.shipment.show'))
                <a href="{{ route('admin.shipment.show', $shipment->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-send"></i> {{ $shipment->code }}</a>
            @endif
            @if ($stage === 'draft' && $lines->isNotEmpty() && adminCan('admin.commercial.finalizeci'))
                <form method="POST" action="{{ route('admin.commercial.finalizeci', $item->id) }}"
                      onsubmit="return confirm('{{ __('Make this invoice final? Its lines and total are then fixed.') }}')">@csrf
                    <button class="btn btn-sm btn-primary"><i class="bi bi-patch-check"></i> @lang('Make Final')</button>
                </form>
            @endif
            @if ($stage === 'final' && ! $exp && adminCan('admin.expform.create'))
                <a href="{{ route('admin.expform.create', ['shipment_id' => $item->shipment_id, 'commercial_invoice_id' => $item->id]) }}" class="btn btn-sm btn-primary"><i class="bi bi-bank"></i> @lang('Record EXP')</a>
            @endif
        </div>
    </div>
    @if ($realized > 0)
        <div class="card-body small">
            @lang('Received so far'): <span class="fw-semibold">{{ $currency }} {{ Export::money($realized) }}</span>
            · @lang('Still due'): <span class="fw-semibold">{{ $currency }} {{ Export::money(max(0, $item->total - $realized)) }}</span>
        </div>
    @endif
</div>
