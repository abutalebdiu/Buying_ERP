{{--
    "Record" on a permit: a shipment or a sales contract, picked from one dropdown; the "For" field
    says which. A company licence names no record. The request checks the pair (App\Rules\PermitTarget).
--}}
@php
    use Illuminate\Support\Facades\DB;

    $targetValue = (string) old('related_id', $item?->related_id ?? request()->query('related_id'));
    $targetFor = old('related_type', $item?->related_type ?? request()->query('related_type'));
    $targetShipments = DB::table('shipments')->whereNull('deleted_at')->orderByDesc('id')->limit(500)->pluck('code', 'id');
    $targetContracts = DB::table('sales_contracts')->whereNull('deleted_at')->orderByDesc('id')->limit(500)->pluck('code', 'id');
@endphp
<x-form-field label="Record" name="related_id" width="col-12 col-md-4" hint="The shipment or sales contract this permit covers. Empty for a company licence.">
    <select id="related_id" name="related_id" class="form-select {{ $invalid('related_id') }}">
        <option value="" data-company="@lang('Company licence - no record')" data-shipment="@lang('Select a shipment')" data-sales_contract="@lang('Select a sales contract')">@lang('Select')</option>
        <optgroup label="@lang('Shipments')" data-for="shipment">
            @foreach ($targetShipments as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected($targetFor === 'shipment' && $targetValue === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </optgroup>
        <optgroup label="@lang('Sales contracts')" data-for="sales_contract">
            @foreach ($targetContracts as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected($targetFor === 'sales_contract' && $targetValue === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </optgroup>
    </select>
</x-form-field>
@push('script')
<script>
    (function () {
        const kind = document.getElementById('related_type');
        const target = document.getElementById('related_id');
        if (!kind || !target) return;
        function sync() {
            target.querySelectorAll('optgroup').forEach(function (group) {
                const show = group.dataset.for === kind.value;
                group.hidden = !show;
                group.disabled = !show;
            });
            const empty = target.querySelector('option[value=""]');
            empty.textContent = empty.dataset[kind.value] || empty.dataset.company;
            const chosen = target.selectedOptions[0];
            if (chosen && chosen.parentElement.disabled) target.value = '';
            target.disabled = kind.value === 'company' || kind.value === '';
        }
        kind.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
