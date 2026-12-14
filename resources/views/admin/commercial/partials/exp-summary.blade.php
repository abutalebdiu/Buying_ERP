{{--
    An EXP form's state (D07): full invoice value, hand to the AD bank within 14 days of shipping,
    money home within 4 months. In the buying-house model the factory is the exporter, so this is
    tracking only. Expects $item (the EXP form).
--}}
@php
    use App\Support\Export;
    use Illuminate\Support\Facades\DB;

    [$key, $label, $color] = Export::expState($item);
    $currency = Export::currencyCode($item->currency_id);
    $realized = Export::realized($item->commercial_invoice_id);
    $model = DB::table('shipments')->where('id', $item->shipment_id)->value('business_model');
    $cards = [
        ['Status', $label, $model === 'agency' ? __('Factory is the exporter: tracking only') : __('We are the exporter'), 'bi-bank', $color],
        ['EXP Value', $currency . ' ' . Export::money($item->value), __('Full invoice value · BDT :v', ['v' => Export::money($item->base_amount)]), 'bi-cash-stack', 'primary'],
        ['To Bank By', $item->submit_due_on ? \Carbon\Carbon::parse($item->submit_due_on)->format('d M Y') : '-', $item->submitted_on ? __('Submitted :d', ['d' => \Carbon\Carbon::parse($item->submitted_on)->format('d M Y')]) : __('Not submitted yet'), 'bi-send', $item->submitted_on ? 'success' : ($key === 'overdue' ? 'danger' : 'warning')],
        ['Money Due By', $item->repatriation_due_on ? \Carbon\Carbon::parse($item->repatriation_due_on)->format('d M Y') : '-', __('Received :c :v', ['c' => $currency, 'v' => Export::money($realized)]), 'bi-arrow-down-left-circle', $key === 'realized' ? 'success' : ($key === 'repatriation_overdue' ? 'danger' : 'secondary')],
    ];
@endphp

@include('admin.commercial.partials.cards')
