{{--
    "Applies to" for a commission rule: one dropdown over product categories and styles.
    The Scope field says which table the id belongs to; the request checks the pair
    (App\Rules\CommissionScopeExists). A small script hides the group that does not fit.
--}}
@php
    $scopeValue = (string) old('scope_id', $item?->scope_id ?? request()->query('scope_id'));
    $agreementBuyer = \Illuminate\Support\Facades\DB::table('commission_agreements')
        ->where('id', old('commission_agreement_id', $item?->commission_agreement_id ?? request()->query('commission_agreement_id')))
        ->value('buyer_id');
    $scopeCategories = \Illuminate\Support\Facades\DB::table('product_categories')->whereNull('deleted_at')
        ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->scope_id))->orderBy('name')->pluck('name', 'id');
    // Only this buyer's styles: a rule in H&M's agreement cannot point at another buyer's style.
    $scopeStyles = \Illuminate\Support\Facades\DB::table('styles')->whereNull('deleted_at')
        ->when($agreementBuyer, fn ($q) => $q->where('buyer_id', $agreementBuyer))
        ->orderBy('style_no')->pluck('style_no', 'id');
@endphp
<x-form-field label="Applies To" name="scope_id" width="col-12 col-md-4" hint="Pick a category or a style; leave empty for the whole agreement.">
    <select id="scope_id" name="scope_id" class="form-select {{ $invalid('scope_id') }}">
        <option value="" data-all="@lang('Whole agreement')" data-product_category="@lang('Select a category')" data-style="@lang('Select a style')">@lang('Whole agreement')</option>
        <optgroup label="@lang('Product category')" data-scope="product_category">
            @foreach ($scopeCategories as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected(old('scope', $item?->scope) === 'product_category' && $scopeValue === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </optgroup>
        <optgroup label="@lang('Style')" data-scope="style">
            @foreach ($scopeStyles as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected(old('scope', $item?->scope) === 'style' && $scopeValue === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </optgroup>
    </select>
</x-form-field>
@push('script')
<script>
    (function () {
        const scope = document.getElementById('scope');
        const target = document.getElementById('scope_id');
        if (!scope || !target) return;
        function sync() {
            target.querySelectorAll('optgroup').forEach(function (group) {
                const show = group.dataset.scope === scope.value;
                group.hidden = !show;
                group.disabled = !show;
            });
            const empty = target.querySelector('option[value=""]');
            empty.textContent = empty.dataset[scope.value] || empty.dataset.all;
            const chosen = target.selectedOptions[0];
            if (chosen && chosen.parentElement.disabled) target.value = '';
            target.disabled = scope.value === 'all' || scope.value === '';
        }
        scope.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
