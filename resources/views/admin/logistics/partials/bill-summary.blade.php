{{--
    A freight, C&F or transport bill (design 7.10): what it comes to, what is paid and what is left,
    and whether it is past its due date. Nothing here posts to the ledger; Finance does that later.
    Expects $item (the bill).
--}}
@php
    use App\Support\Logistics;
    use Carbon\Carbon;
    use Illuminate\Support\Facades\DB;

    $code = DB::table('currencies')->where('id', $item->currency_id)->value('code');
    $due = round((float) $item->amount - (float) $item->paid_amount, 4);
    $dueOn = $item->due_on ? Carbon::parse($item->due_on) : null;
    $late = $due > 0.004 && $dueOn && $dueOn->lt(now()->startOfDay());
    $cards = [
        ['Bill Amount', $code . ' ' . Logistics::money($item->amount), __('BDT :a at :r', ['a' => Logistics::money($item->base_amount), 'r' => rtrim(rtrim(number_format((float) $item->exchange_rate, 6), '0'), '.')]), 'bi-receipt', 'primary'],
        ['Paid', $code . ' ' . Logistics::money($item->paid_amount), $item->amount > 0 ? __(':p% of the bill', ['p' => round((float) $item->paid_amount / (float) $item->amount * 100)]) : '', 'bi-check2-circle', 'success'],
        ['Still to Pay', $code . ' ' . Logistics::money($due), $due > 0.004 ? ($dueOn ? ($late ? __('Was due :d', ['d' => $dueOn->format('d M Y')]) : __('Due :d', ['d' => $dueOn->format('d M Y')])) : __('No due date')) : __('Settled'), 'bi-hourglass-split', $due > 0.004 ? ($late ? 'danger' : 'warning') : 'success'],
    ];
@endphp

@include('admin.commercial.partials.cards')
