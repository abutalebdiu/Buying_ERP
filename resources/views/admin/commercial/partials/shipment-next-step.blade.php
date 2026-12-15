{{--
    Where a shipment stands, step by step, from goods lines to money received, with the next step
    marked and a link to do it where the user may. Expects $item (the shipment).
--}}
@php
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Route;

    $sid = $item->id;
    $alive = fn ($table) => DB::table($table)->whereNull('deleted_at');
    $stage = $item->stage ?: 'draft';
    $cis = $alive('commercial_invoices')->where('shipment_id', $sid)->get(['id', 'lc_id', 'stage']);
    $finalCi = $cis->firstWhere('stage', 'final');
    $ciIds = $cis->pluck('id');
    $onLc = $finalCi && $finalCi->lc_id;
    $toBank = $ciIds->isNotEmpty() && ($alive('lc_document_submissions')->whereIn('commercial_invoice_id', $ciIds)->exists()
        || $alive('bill_submissions')->whereIn('commercial_invoice_id', $ciIds)->exists());
    $paid = $ciIds->isNotEmpty() && $alive('realizations')->whereIn('commercial_invoice_id', $ciIds)->exists();
    $link = function ($route, $query) {
        return Route::has($route) && adminCan($route) ? route($route, $query) : null;
    };
    $ciQuery = ['commercial_invoice_id' => optional($finalCi)->id];
    $steps = [
        ['Goods lines', DB::table('shipment_lines')->where('shipment_id', $sid)->exists(), $link('admin.shipmentline.create', ['shipment_id' => $sid])],
        ['Final commercial invoice', (bool) $finalCi, $link('admin.commercialinvoice.create', ['shipment_id' => $sid])],
        ['Packing list', $alive('packing_lists')->where('shipment_id', $sid)->exists(), $link('admin.packinglist.create', ['shipment_id' => $sid])],
        ['EXP form', $alive('exp_forms')->where('shipment_id', $sid)->exists(), $link('admin.expform.create', ['shipment_id' => $sid])],
        ['Bill of export', $alive('export_declarations')->where('shipment_id', $sid)->exists(), $link('admin.exportdeclaration.create', ['shipment_id' => $sid])],
        ['Shipped (B/L)', $stage === 'shipped', '#shipment-summary'],
        ['Documents to bank', $toBank, $finalCi ? $link($onLc ? 'admin.lcdocumentsubmission.create' : 'admin.billsubmission.create', $ciQuery) : null],
        ['Money received', $paid, $finalCi ? $link('admin.realization.create', $ciQuery) : null],
    ];
    $done = collect($steps)->filter(fn ($s) => $s[1])->count();
    $nextIndex = collect($steps)->search(fn ($s) => ! $s[1]);
    $percent = (int) round($done * 100 / count($steps));
@endphp

@if ($stage !== 'cancelled')
    <div class="card mb-3 erp-next-step">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold"><i class="bi bi-signpost-split"></i> @lang('Next Step')</span>
            <span class="small text-muted">@lang(':done of :all steps done', ['done' => $done, 'all' => count($steps)])</span>
        </div>
        <div class="card-body">
            <div class="progress mb-3" style="height: 8px;" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="@lang('Progress')">
                <div class="progress-bar {{ $percent === 100 ? 'bg-success' : '' }}" style="width: {{ $percent }}%"></div>
            </div>
            @if ($nextIndex === false)
                <p class="mb-2 text-success"><i class="bi bi-check2-circle"></i> @lang('All steps are done for this shipment.')</p>
            @else
                <p class="mb-2">
                    <strong>@lang('Next'):</strong> @lang($steps[$nextIndex][0])
                    @if ($steps[$nextIndex][2])
                        <a href="{{ $steps[$nextIndex][2] }}" class="btn btn-sm btn-primary ms-2">@lang('Do it now')</a>
                    @endif
                </p>
            @endif
            <ol class="list-unstyled d-flex flex-wrap gap-2 mb-0">
                @foreach ($steps as $i => [$label, $isDone, $url])
                    <li>
                        @if ($isDone)
                            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle"><i class="bi bi-check2"></i> @lang($label)</span>
                        @elseif ($i === $nextIndex)
                            <span class="badge bg-primary"><i class="bi bi-arrow-right-circle"></i> @lang($label)</span>
                        @else
                            <span class="badge bg-light text-muted border">{{ $i + 1 }}. @lang($label)</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
@endif
