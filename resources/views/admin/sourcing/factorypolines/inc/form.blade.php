{{--
    Add / edit form for Factory PO Lines. The rules live in App\Http\Requests\Admin\Sourcing\FactoryPoLineRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Factory PO Line') : __('Add New Factory PO Line')"
             :action="$item ? route('admin.factorypoline.update', $item->id) : route('admin.factorypoline.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.factorypoline.index')"
             back-label="Factory PO Lines"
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

    <x-form-field label="Factory PO" name="factory_po_id" width="col-12 col-md-4" required>
        <select id="factory_po_id" name="factory_po_id" class="form-select {{ $invalid('factory_po_id') }}" required>
            <option value="">@lang('Select Factory PO')</option>
            @foreach ($factoryPoOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('factory_po_id', $item?->factory_po_id ?? request()->query('factory_po_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    @include('admin.sourcing.fields.po-line', ['item' => $item ?? null])

    <x-form-field label="Qty" name="qty" width="col-12 col-md-4" required>
        <input type="number" id="qty" name="qty" class="form-control {{ $invalid('qty') }}"
               value="{{ old('qty', $item?->qty ?? '0.000') }}" required step="0.001" min="1">
    </x-form-field>


    <x-form-field label="Price / pc" name="price" width="col-12 col-md-4" required>
        <input type="number" id="price" name="price" class="form-control {{ $invalid('price') }}"
               value="{{ old('price', $item?->price ?? '0.0000') }}" required step="0.0001" min="0.0001">
    </x-form-field>

</x-form-card>
