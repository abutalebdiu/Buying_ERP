{{--
    Commission money received (design 7.12, D05): how much is set against invoices, what is left, and the
    income in BDT under the company's rule (on receipt: at this money's rate; at shipment: the rate difference).
    Lists the payer's open invoices in the same currency to set the money against. Expects $item (the receipt).
--}}
@php
    use App\Support\Export;
    use App\Support\Income;
    use Illuminate\Support\Facades\DB;

    $code = Export::currencyCode($item->currency_id);
    $allocated = Income::allocated((int) $item->id);
    $left = round((float) $item->amount - $allocated, 4);
    $inc = Income::receiptIncome((object) $item->getAttributes());
    $openInvoices = DB::table('commission_invoices')->whereNull('deleted_at')->where('status', 'Active')
        ->where('payer_id', $item->payer_id)->where('currency_id', $item->currency_id)->orderBy('due_on')->get()
        ->map(function ($i) { $i->open = Income::invoiceOpen($i); return $i; })->filter(fn ($i) => $i->open > 0.005)->values();
    $cards = [
        ['Received', $code . ' ' . Export::money($item->amount), __('BDT :a at :r', ['a' => Export::money($item->base_amount), 'r' => rtrim(rtrim(number_format((float) $item->exchange_rate, 4), '0'), '.')]), 'bi-cash-coin', 'primary'],
        ['Bank Charges', $code . ' ' . Export::money($item->bank_charges), __('Net to bank :n', ['n' => Export::money((float) $item->amount - (float) $item->bank_charges)]), 'bi-bank', 'secondary'],
        ['Set Against Invoices', $code . ' ' . Export::money($allocated), $left > 0.005 ? __(':l not yet set (advance)', ['l' => Export::money($left)]) : __('All of it'), 'bi-link-45deg', $left > 0.005 ? 'warning' : 'success'],
        Income::atShipment()
            ? ['Exchange Difference', 'BDT ' . Export::money($inc['fx']), __('Income was booked at shipment (IFRS 15)'), 'bi-arrow-left-right', $inc['fx'] >= 0 ? 'success' : 'danger']
            : ['Income (BDT)', Export::money($inc['income']), __('Counted now, as the money came (D05)'), 'bi-graph-up-arrow', 'info'],
    ];
@endphp

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-cash-stack"></i></span>
            <h6 class="erp-title mb-0">@lang('Commission Received')</h6>
        </div>
    </div>
    <div class="card-body pt-0">
        @include('admin.commercial.partials.cards')
        @if ($left > 0.005 && $openInvoices->count())
            <div class="mt-3">
                <div class="small fw-semibold mb-1">@lang('Open invoices of this payer in :c', ['c' => $code])</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>@lang('Invoice')</th><th>@lang('Due')</th><th class="text-end">@lang('Open')</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($openInvoices as $i)
                                @php [$st, $stLabel] = Income::invoiceState($i); @endphp
                                <tr>
                                    <td><a href="{{ route('admin.commissioninvoice.show', $i->id) }}">{{ $i->code }}</a></td>
                                    <td>{!! Income::badge($st, $stLabel) !!}</td>
                                    <td class="text-end">{{ Export::money($i->open) }}</td>
                                    <td class="text-end">
                                        @if (adminCan('admin.commissionreceiptallocation.create'))
                                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.commissionreceiptallocation.create', ['commission_receipt_id' => $item->id, 'commission_invoice_id' => $i->id]) }}">@lang('Set Against')</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>
