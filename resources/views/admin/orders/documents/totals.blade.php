{{--
    Discount → AIT → VAT, in the order they are applied.
    Only the type and rate are submitted values that matter; every amount is
    recalculated on the server (App\Lib\DocumentTotals).
    Expects: $document, $defaultType
--}}
@php
    // What was recorded when the document was raised; a new one uses today's balance.
    $recordedFor = $document->exists ? (int) $document->customer_id : 0;
    $recorded = $document->exists && $document->previous_due !== null ? (float) $document->previous_due : null;
@endphp
<div class="card">
    <div class="card-header"><h6 class="mb-0">@lang('Summary')</h6></div>
    <div class="card-body">
        <div class="d-flex justify-content-between mb-3">
            <span>@lang('Sub Total')</span>
            <strong id="subTotal">0.00</strong>
        </div>

        @foreach (['discount' => 'Discount', 'ait' => 'AIT', 'vat' => 'VAT'] as $key => $label)
            @php $type = old($key . '_type', $document->{$key . '_type'} ?: $defaultType); @endphp
            <div class="row g-2 align-items-center mb-2">
                <label class="col-3 col-form-label" for="{{ $key }}">{{ __($label) }}</label>
                <div class="col-4">
                    <select name="{{ $key }}_type" id="{{ $key }}_type" class="form-select form-select-sm"
                        aria-label="{{ __($label . ' type') }}">
                        <option value="Percentage" @selected($type === 'Percentage')>%</option>
                        <option value="Fixed" @selected($type === 'Fixed')>@lang('Fixed')</option>
                    </select>
                </div>
                <div class="col-2">
                    <input type="number" step="0.01" min="0" name="{{ $key }}" id="{{ $key }}"
                        class="form-control form-control-sm text-end @error($key) is-invalid @enderror"
                        value="{{ old($key, (float) $document->{$key}) }}">
                </div>
                <div class="col-3 text-end" id="{{ $key }}Amount">0.00</div>
            </div>
        @endforeach

        <div class="d-flex justify-content-between border-top pt-3 mt-3 fs-5">
            <strong>@lang('Grand Total')</strong>
            <strong id="grandTotal">0.00</strong>
        </div>

        <div id="dueBox" class="border-top mt-3 pt-3" data-recorded="{{ $recorded }}" data-recorded-for="{{ $recordedFor }}">
            <div class="d-flex justify-content-between">
                <span>@lang('Previous Due')</span><strong id="previousDue">—</strong>
            </div>
            <div class="d-flex justify-content-between">
                <span>@lang('Total Due')</span><strong id="totalDue" class="text-danger">—</strong>
            </div>
            <small class="text-muted">@lang('Saved as a record with this document. Not printed.')</small>
        </div>
    </div>
</div>
