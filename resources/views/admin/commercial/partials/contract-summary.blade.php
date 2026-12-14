{{-- A sales contract: value used by its orders and what is left, with tolerance. Expects $item. --}}
@php
    use App\Support\Export;
    use Illuminate\Support\Facades\DB;

    $currency = Export::currencyCode($item->currency_id);
    $used = (float) DB::table('sales_contract_orders')->where('sales_contract_id', $item->id)->sum('value');
    $cap = (float) $item->value * (1 + (float) $item->tolerance_pct / 100);
    $invoiced = (float) DB::table('commercial_invoices')->whereNull('deleted_at')->where('sales_contract_id', $item->id)->where('stage', 'final')->sum('total');
    $exp = $item->expires_on ? \Carbon\Carbon::parse($item->expires_on) : null;
    $cards = [
        ['Contract Value', $currency . ' ' . Export::money($item->value), (float) $item->tolerance_pct > 0 ? __('Up to :v with tolerance', ['v' => Export::money($cap)]) : __('No tolerance'), 'bi-file-earmark-text', 'primary'],
        ['On Orders', $currency . ' ' . Export::money($used), __(':v left', ['v' => Export::money(max(0, $cap - $used))]), 'bi-bag-check', $used > $cap + 0.005 ? 'danger' : 'secondary'],
        ['Invoiced', $currency . ' ' . Export::money($invoiced), __('Final invoices against this contract'), 'bi-receipt', 'secondary'],
        ['Expires', $exp ? $exp->format('d M Y') : '-', $exp ? ($exp->isPast() ? __('Expired') : __(':d days left', ['d' => (int) now()->startOfDay()->diffInDays($exp, false)])) : '', 'bi-calendar-x', $exp && $exp->isPast() ? 'danger' : 'success'],
    ];
@endphp

@include('admin.commercial.partials.cards')
