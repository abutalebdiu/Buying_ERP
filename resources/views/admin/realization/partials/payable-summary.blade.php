{{--
    What we owe a factory on a pass-through order (D04): the buyer's money comes to us, the factory's price
    is a liability, not our cost. Shows how it is settled (paid direct, paid out of export money, debit notes, claim deductions).
    Expects $item (the factory payable).
--}}
@php
    use App\Support\Export;
    use App\Support\Income;
    use Carbon\Carbon;

    $code = Export::currencyCode($item->currency_id);
    $s = Income::payableSettled((object) $item->getAttributes());
    $value = $item->order_id && $item->factory_id ? Income::factoryValue((int) $item->order_id, (int) $item->factory_id) : 0;
    $due = $item->due_on ? Carbon::parse($item->due_on) : null;
    $late = $due && $s['open'] > 0.005 && $due->lt(now()->startOfDay());
    $cards = [
        ['Owed to Factory', $code . ' ' . Export::money($item->amount), __('Factory price of goods shipped: :v', ['v' => Export::money($value)]), 'bi-building', 'primary'],
        ['Paid Direct', $code . ' ' . Export::money($s['paid']), $item->paid_on ? Carbon::parse($item->paid_on)->format('d M Y') : '', 'bi-send', 'secondary'],
        ['From Export Money', $code . ' ' . Export::money($s['export']), trim(($s['notes'] > 0 ? __('Debit notes :n', ['n' => Export::money($s['notes'])]) : '') . ($s['recovered'] > 0 ? ' ' . __('Claim deducted :r', ['r' => Export::money($s['recovered'])]) : '')) ?: __('No debit notes or claim deductions'), 'bi-arrow-left-right', 'info'],
        ['Still to Pay', $code . ' ' . Export::money(max(0, $s['open'])), $due ? ($late ? __('Due :d, late', ['d' => $due->format('d M Y')]) : __('Due :d', ['d' => $due->format('d M Y')])) : __('No due date'), 'bi-hourglass-split', $s['open'] <= 0.005 ? 'success' : ($late ? 'danger' : 'warning')],
    ];
@endphp

<div class="card mt-3">
    <div class="card-header d-flex align-items-center gap-2">
        <span class="erp-icon erp-icon-sm"><i class="bi bi-building"></i></span>
        <h6 class="erp-title mb-0">@lang('Owed to the Factory')</h6>
    </div>
    <div class="card-body pt-0">
        @include('admin.commercial.partials.cards')
        <div class="small text-muted mt-2"><i class="bi bi-info-circle"></i> @lang('The buyer\'s full payment comes through us; the factory\'s price is money we hold for the factory (a liability), not our cost (D04).')</div>
    </div>
</div>
