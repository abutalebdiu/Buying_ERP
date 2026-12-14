{{-- A stock transfer's state and its Post step. Expects $item (the transfer). --}}
@php
    use App\Support\Inventory;
    use Illuminate\Support\Facades\DB;

    $stage = $item->stage ?: 'draft';
    $lines = DB::table('stock_transfer_lines')->where('stock_transfer_id', $item->id)->get();
    $poster = $item->posted_by ? DB::table('admins')->where('id', $item->posted_by)->value('name') : null;
    $short = $stage === 'draft' ? $lines->filter(fn ($l) => Inventory::balance((int) $l->product_id, (int) $item->from_warehouse_id, $l->lot_id, $l->bin_id) + 0.0005 < (float) $l->qty)->count() : 0;
    $cards = [
        ['Stage', $item->stage_label, $stage === 'draft' ? __('Add lines, then post') : (($item->posted_at ? \Carbon\Carbon::parse($item->posted_at)->format('d M Y') : '') . ($poster ? ' · ' . $poster : '')), $stage === 'posted' ? 'bi-truck' : 'bi-pencil-square', Inventory::STAGE_COLORS[$stage]],
        ['From', $item->fromWarehouse?->name, __('Goods leave here'), 'bi-box-arrow-up-right', 'secondary'],
        ['To', $item->toWarehouse?->name, __('Goods arrive here'), 'bi-box-arrow-in-down-right', 'primary'],
        ['Lines', number_format($lines->count()), __(':q units in all', ['q' => Inventory::qty($lines->sum('qty'))]), 'bi-list-check', $short ? 'danger' : 'primary'],
    ];
@endphp

@include('admin.inventory.partials.cards')

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-arrow-left-right"></i></span>
            <h6 class="erp-title mb-0">@lang('Transfer')</h6>
            {!! Inventory::stageBadge($stage) !!}
        </div>
        @if ($stage === 'draft' && $lines->isNotEmpty() && adminCan('admin.inventory.posttransfer'))
            <form method="POST" action="{{ route('admin.inventory.posttransfer', $item->id) }}"
                  onsubmit="return confirm('{{ __('Post this transfer? The goods move and the transfer is then fixed.') }}')">@csrf
                <button class="btn btn-sm btn-primary" @disabled($short)><i class="bi bi-truck"></i> @lang('Post Transfer')</button>
            </form>
        @endif
    </div>
    <div class="card-body">
        @if ($short)
            <div class="alert alert-danger mb-0"><i class="bi bi-exclamation-triangle"></i> @lang(':n line(s) ask for more than is now at that lot and bin. Change them before posting.', ['n' => $short])</div>
        @elseif ($stage === 'draft')
            <div class="small text-muted mb-0"><i class="bi bi-info-circle"></i> @lang('Each line takes stock from a lot and bin of the source warehouse and puts it in a bin of the other. Reserved stock does not move.')</div>
        @else
            <div class="alert alert-success mb-0"><i class="bi bi-check2-circle"></i> @lang('Posted: the goods are now in :to.', ['to' => $item->toWarehouse?->name])</div>
        @endif
    </div>
</div>
