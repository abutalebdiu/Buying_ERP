{{--
    "Chosen Quote" on a comparative statement: only this RFQ's quotes, cheapest (in BDT) first,
    with lead time and validity so the choice can be made from the list itself.
--}}
@php
    $quoteValue = (string) old('selected_quote_id', $item?->selected_quote_id ?? request()->query('selected_quote_id'));
    $quoteRfqId = old('rfq_id', $item?->rfq_id ?? request()->query('rfq_id'));
    $quoteOptions = \Illuminate\Support\Facades\DB::table('rfq_quotes as q')
        ->leftJoin('users as f', 'f.id', '=', 'q.factory_id')
        ->leftJoin('currencies as c', 'c.id', '=', 'q.currency_id')
        ->where('q.rfq_id', $quoteRfqId ?: 0)->orderBy('q.base_amount')
        ->get(['q.id', 'f.code', 'f.company_name', 'q.price', 'c.code as cur', 'q.base_amount', 'q.lead_days', 'q.valid_until'])
        ->mapWithKeys(fn ($q) => [$q->id => trim(($q->code ? $q->code . ' - ' : '') . $q->company_name) . ' · ' . $q->cur . ' ' . rtrim(rtrim(number_format((float) $q->price, 4), '0'), '.')
            . ' (BDT ' . number_format((float) $q->base_amount, 2) . ')' . ($q->lead_days ? ' · ' . $q->lead_days . ' ' . __('days') : '')
            . ($q->valid_until && $q->valid_until < now()->toDateString() ? ' · ' . __('expired') : '')]);
@endphp
<x-form-field label="Chosen Quote" name="selected_quote_id" width="col-12 col-md-8" required
              hint="Quotes on this RFQ, lowest price in BDT first.">
    <select id="selected_quote_id" name="selected_quote_id" class="form-select {{ $invalid('selected_quote_id') }}" required>
        <option value="">@lang('Select Quote')</option>
        @foreach ($quoteOptions as $optionId => $optionLabel)
            <option value="{{ $optionId }}" @selected($quoteValue === (string) $optionId)>{{ $optionLabel }}</option>
        @endforeach
    </select>
</x-form-field>
