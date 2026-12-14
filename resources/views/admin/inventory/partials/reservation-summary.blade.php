{{-- A reservation: how much of the product the warehouse holds, what is held, what is free; Release. Expects $item. --}}
@php
    use App\Support\Inventory;
    use Illuminate\Support\Facades\DB;

    $onHand = Inventory::onHand((int) $item->product_id, (int) $item->warehouse_id);
    $reserved = Inventory::reserved((int) $item->product_id, (int) $item->warehouse_id);
    $releaser = $item->released_by ? DB::table('admins')->where('id', $item->released_by)->value('name') : null;
    $cards = [
        ['This Reservation', Inventory::qty($item->qty), $item->released_at ? __('Released :d', ['d' => $item->released_label]) . ($releaser ? ' · ' . $releaser : '') : __('Held for :o', ['o' => $item->order?->oid]), $item->released_at ? 'bi-unlock' : 'bi-lock', $item->released_at ? 'secondary' : 'warning'],
        ['On Hand', Inventory::qty($onHand), $item->warehouse?->name, 'bi-box-seam', 'primary'],
        ['Reserved', Inventory::qty($reserved), __('All open reservations here'), 'bi-lock', 'warning'],
        ['Free', Inventory::qty($onHand - $reserved), __('Can be moved or reserved'), 'bi-check2-circle', $onHand - $reserved < 0 ? 'danger' : 'success'],
    ];
@endphp

@include('admin.inventory.partials.cards')

@if (! $item->released_at && adminCan('admin.inventory.releasereservation'))
    <div class="card mt-3">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="small text-muted"><i class="bi bi-info-circle"></i> @lang('Release the reservation when the goods are used for the order or no longer needed.')</div>
            <form method="POST" action="{{ route('admin.inventory.releasereservation', $item->id) }}" onsubmit="return confirm('{{ __('Release this reservation?') }}')">@csrf
                <button class="btn btn-sm btn-primary"><i class="bi bi-unlock"></i> @lang('Release')</button>
            </form>
        </div>
    </div>
@endif
