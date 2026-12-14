{{--
    A stock count: lines filled from the system, the counted qty typed per line, and the Post step
    (by another user than the one who made the count). Expects $item (the count).
--}}
@php
    use App\Support\Inventory;
    use Illuminate\Support\Facades\DB;

    $stage = $item->stage ?: 'draft';
    $lines = DB::table('stocktake_lines')->where('stocktake_id', $item->id)->get();
    $counted = $lines->whereNotNull('counted_qty');
    $diffs = $counted->filter(fn ($l) => abs((float) $l->difference) >= 0.0005);
    $poster = $item->posted_by ? DB::table('admins')->where('id', $item->posted_by)->value('name') : null;
    $self = (int) $item->entry_id === (int) auth('admin')->id();
    $cards = [
        ['Stage', $item->stage_label, $stage === 'draft' ? __('Count, then another user posts') : (($item->posted_at ? \Carbon\Carbon::parse($item->posted_at)->format('d M Y') : '') . ($poster ? ' · ' . $poster : '')), $stage === 'posted' ? 'bi-clipboard2-check' : 'bi-pencil-square', Inventory::STAGE_COLORS[$stage]],
        ['Counted', $counted->count() . ' / ' . $lines->count(), __('Lines with a counted qty'), 'bi-123', $lines->count() && $counted->count() === $lines->count() ? 'success' : 'warning'],
        ['Differences', number_format($diffs->count()), __(':p over · :m short', ['p' => $diffs->where('difference', '>', 0)->count(), 'm' => $diffs->where('difference', '<', 0)->count()]), 'bi-plus-slash-minus', $diffs->count() ? 'danger' : 'secondary'],
        ['Warehouse', $item->warehouse?->name, \Carbon\Carbon::parse($item->counted_on)->format('d M Y'), 'bi-building', 'primary'],
    ];
@endphp

@include('admin.inventory.partials.cards')

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-clipboard2-data"></i></span>
            <h6 class="erp-title mb-0">@lang('Stock Count')</h6>
            {!! Inventory::stageBadge($stage) !!}
        </div>
        @if ($stage === 'draft')
            <div class="d-flex flex-wrap gap-2">
                @if (adminCan('admin.inventory.fillstocktake'))
                    <form method="POST" action="{{ route('admin.inventory.fillstocktake', $item->id) }}">@csrf
                        <button class="btn btn-sm btn-outline-primary"><i class="bi bi-list-check"></i> @lang('Fill Lines from System')</button>
                    </form>
                @endif
                @if ($lines->isNotEmpty() && adminCan('admin.inventory.poststocktake'))
                    <form method="POST" action="{{ route('admin.inventory.poststocktake', $item->id) }}"
                          onsubmit="return confirm('{{ __('Post this count? Each difference goes into or out of stock and the count is then fixed.') }}')">@csrf
                        <button class="btn btn-sm btn-primary" @disabled($self || $counted->count() !== $lines->count())><i class="bi bi-clipboard2-check"></i> @lang('Post Count')</button>
                    </form>
                @endif
            </div>
        @endif
    </div>
    <div class="card-body">
        @if ($stage === 'posted')
            <div class="alert alert-success mb-0"><i class="bi bi-check2-circle"></i> @lang('Posted: stock now matches the count.')</div>
        @elseif ($lines->isEmpty())
            <div class="small text-muted"><i class="bi bi-info-circle"></i> @lang('Fill the lines from the system, then type what you counted on each. Add a line for anything found that the system does not hold.')</div>
        @else
            <div class="small text-muted"><i class="bi bi-info-circle"></i>
                @if ($self) @lang('You made this count, so another user posts it.') @else @lang('Posting reads the system qty again, so stock that moved after the count is not adjusted twice.') @endif
                @if ($counted->count() !== $lines->count()) @lang(':n line(s) still have no counted qty.', ['n' => $lines->count() - $counted->count()]) @endif
            </div>
        @endif
    </div>
</div>
