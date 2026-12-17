{{--
    A buyer's claim (design 7.12): what was claimed and agreed, who bears it (the factory, us), what is recovered
    from the factory and what is credited to the buyer. Expects $item (the claim).
--}}
@php
    use App\Support\Export;
    use App\Support\Income;

    $code = Export::currencyCode($item->currency_id);
    $recovered = Income::recovered((int) $item->id);
    $credited = Income::claimCredited((int) $item->id);
    $lines = Income::claimLinesTotal((int) $item->id);
    $agreed = in_array($item->stage, ['agreed', 'settled'], true);
    $stageColor = ['open' => 'warning', 'agreed' => 'primary', 'settled' => 'success', 'rejected' => 'secondary'][$item->stage ?? ''] ?? 'secondary';
    $cards = [
        ['Claimed', $code . ' ' . Export::money($item->claimed_amount), $lines > 0 ? __('Lines :l', ['l' => Export::money($lines)]) : __(Income::CLAIM_TYPES[$item->claim_type ?? ''] ?? ''), 'bi-exclamation-diamond', 'danger'],
        ['Agreed', $agreed ? $code . ' ' . Export::money($item->agreed_amount) : '-', $agreed ? __('Buyer gave up :b', ['b' => Export::money($item->buyer_share)]) : __(Income::CLAIM_STAGES[$item->stage ?? ''] ?? ''), 'bi-hand-thumbs-up', $agreed ? 'primary' : 'secondary'],
        ['Factory Bears', $code . ' ' . Export::money($item->factory_share), __('Recovered :r', ['r' => Export::money($recovered)]), 'bi-building', (float) $item->factory_share - $recovered > 0.005 ? 'warning' : 'success'],
        ['We Bear', $code . ' ' . Export::money($item->own_share), $credited > 0 ? __('Credited to buyer :c', ['c' => Export::money($credited)]) : __(Income::SETTLE_METHODS[$item->settle_method ?? ''] ?? ''), 'bi-person-badge', 'info'],
    ];
@endphp

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-arrow-return-left"></i></span>
            <h6 class="erp-title mb-0">@lang('Claim')</h6>
            <span class="badge bg-{{ $stageColor }}">{{ __(Income::CLAIM_STAGES[$item->stage ?? ''] ?? $item->stage) }}</span>
        </div>
        <div class="d-flex gap-2">
            @if ($agreed && (float) $item->factory_share - $recovered > 0.005 && adminCan('admin.factoryrecovery.create'))
                <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.factoryrecovery.create', ['buyer_claim_id' => $item->id, 'amount' => round((float) $item->factory_share - $recovered, 2)]) }}"><i class="bi bi-plus-circle"></i> @lang('Recover from Factory')</a>
            @endif
            @if ($agreed && (float) $item->agreed_amount - $credited > 0.005 && $item->settle_method === 'credit_note' && adminCan('admin.creditdebitnote.create'))
                <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.creditdebitnote.create', ['buyer_claim_id' => $item->id, 'note_type' => 'credit', 'party_id' => $item->buyer_id, 'amount' => round((float) $item->agreed_amount - $credited, 2)]) }}"><i class="bi bi-plus-circle"></i> @lang('Credit Note')</a>
            @endif
        </div>
    </div>
    <div class="card-body pt-0">
        @include('admin.commercial.partials.cards')
        @if ($item->description)
            <div class="small mt-2"><span class="text-muted">@lang('What the buyer says:')</span> {{ $item->description }}</div>
        @endif
    </div>
</div>
