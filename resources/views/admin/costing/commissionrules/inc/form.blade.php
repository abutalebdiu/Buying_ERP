{{--
    Add / edit form for Commission Rules. The rules live in App\Http\Requests\Admin\Costing\CommissionRuleRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Commission Rule') : __('Add New Commission Rule')"
             :action="$item ? route('admin.commissionrule.update', $item->id) : route('admin.commissionrule.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.commissionrule.index')"
             back-label="Commission Rules"
             :submit="$item ? 'Update' : 'Save'">

    @if ($errors->any())
        <div class="col-12">
            <div class="alert alert-danger mb-0" role="alert">
                <i class="bi bi-exclamation-triangle"></i> @lang('Please correct the highlighted fields.')
            </div>
        </div>
    @endif

    <div class="col-12">
        <small class="text-muted">@lang('Fields marked') <span class="text-danger">*</span> @lang('are required.')</small>
    </div>

    @if ($returnTo)
        <input type="hidden" name="return_to" value="{{ $returnTo }}">
    @endif

    <x-form-field label="Commission Agreement" name="commission_agreement_id" width="col-12 col-md-4" required>
        <select id="commission_agreement_id" name="commission_agreement_id" class="form-select {{ $invalid('commission_agreement_id') }}" required>
            <option value="">@lang('Select Commission Agreement')</option>
            @foreach ($commissionAgreementOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('commission_agreement_id', $item?->commission_agreement_id ?? request()->query('commission_agreement_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Scope" name="scope" width="col-12 col-md-4" required>
        <select id="scope" name="scope" class="form-select {{ $invalid('scope') }}" required>
            <option value="">@lang('Select Scope')</option>
            @foreach (['all' => 'Whole agreement', 'product_category' => 'Product category', 'style' => 'Style'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('scope', $item?->scope ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    @include('admin.costing.fields.commission-scope', ['item' => $item ?? null])

    <x-form-field label="Basis" name="basis" width="col-12 col-md-4" required>
        <select id="basis" name="basis" class="form-select {{ $invalid('basis') }}" required>
            <option value="">@lang('Select Basis')</option>
            @foreach (['percent' => 'Percent of FOB', 'per_piece' => 'Per piece', 'per_dozen' => 'Per dozen', 'per_order' => 'Per order (fixed)'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('basis', $item?->basis ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Rate" name="rate" width="col-12 col-md-4" required>
        <input type="number" id="rate" name="rate" class="form-control {{ $invalid('rate') }}"
               value="{{ old('rate', $item?->rate ?? '0.000000') }}" required step="0.000001" min="0">
    </x-form-field>


    <x-form-field label="From Qty" name="min_qty" width="col-12 col-md-4" required>
        <input type="number" id="min_qty" name="min_qty" class="form-control {{ $invalid('min_qty') }}"
               value="{{ old('min_qty', $item?->min_qty ?? '0.000') }}" required step="0.001" min="0">
    </x-form-field>


    <x-form-field label="Priority" name="priority" width="col-12 col-md-4" required>
        <input type="number" id="priority" name="priority" class="form-control {{ $invalid('priority') }}"
               value="{{ old('priority', $item?->priority ?? null) }}" required min="1" max="99">
    </x-form-field>

</x-form-card>
