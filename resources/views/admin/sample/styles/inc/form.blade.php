{{--
    Add / edit form for Styles. The rules live in App\Http\Requests\Admin\Sample\StyleRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Style') : __('Add New Style')"
             :action="$item ? route('admin.style.update', $item->id) : route('admin.style.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.style.index')"
             back-label="Styles"
             :submit="$item ? 'Update' : 'Save'"
             :files="true">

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

    <x-form-field label="Style No" name="style_no" width="col-12 col-md-4" required>
        <input type="text" id="style_no" name="style_no" class="form-control {{ $invalid('style_no') }}"
               value="{{ old('style_no', $item?->style_no ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Buyer" name="buyer_id" width="col-12 col-md-4" required>
        <select id="buyer_id" name="buyer_id" class="form-select {{ $invalid('buyer_id') }}" required>
            <option value="">@lang('Select Buyer')</option>
            @foreach ($buyerOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('buyer_id', $item?->buyer_id ?? request()->query('buyer_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Buyer Brand" name="buyer_brand_id" width="col-12 col-md-4">
        <select id="buyer_brand_id" name="buyer_brand_id" class="form-select {{ $invalid('buyer_brand_id') }}">
            <option value="">@lang('Select Buyer Brand')</option>
            @foreach ($buyerBrandOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('buyer_brand_id', $item?->buyer_brand_id ?? request()->query('buyer_brand_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Season" name="season_id" width="col-12 col-md-4">
        <select id="season_id" name="season_id" class="form-select {{ $invalid('season_id') }}">
            <option value="">@lang('Select Season')</option>
            @foreach ($seasonOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('season_id', $item?->season_id ?? request()->query('season_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Product Category" name="product_category_id" width="col-12 col-md-4">
        <select id="product_category_id" name="product_category_id" class="form-select {{ $invalid('product_category_id') }}">
            <option value="">@lang('Select Product Category')</option>
            @foreach ($productCategoryOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('product_category_id', $item?->product_category_id ?? request()->query('product_category_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Product" name="product_id" width="col-12 col-md-4">
        <select id="product_id" name="product_id" class="form-select {{ $invalid('product_id') }}">
            <option value="">@lang('Select Product')</option>
            @foreach ($productOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('product_id', $item?->product_id ?? request()->query('product_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Description" name="description" width="col-12 col-md-4">
        <input type="text" id="description" name="description" class="form-control {{ $invalid('description') }}"
               value="{{ old('description', $item?->description ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Gender" name="gender" width="col-12 col-md-4">
        <select id="gender" name="gender" class="form-select {{ $invalid('gender') }}">
            <option value="">@lang('Select Gender')</option>
            @foreach (['men' => 'Men', 'women' => 'Women', 'boys' => 'Boys', 'girls' => 'Girls', 'unisex' => 'Unisex', 'kids' => 'Kids', 'baby' => 'Baby'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('gender', $item?->gender ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Composition" name="composition" width="col-12 col-md-4">
        <input type="text" id="composition" name="composition" class="form-control {{ $invalid('composition') }}"
               value="{{ old('composition', $item?->composition ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Gsm" name="gsm" width="col-12 col-md-4">
        <input type="number" id="gsm" name="gsm" class="form-control {{ $invalid('gsm') }}"
               value="{{ old('gsm', $item?->gsm ?? null) }}" min="1" max="2000">
    </x-form-field>


    <x-form-field label="Size Set" name="size_set_id" width="col-12 col-md-4">
        <select id="size_set_id" name="size_set_id" class="form-select {{ $invalid('size_set_id') }}">
            <option value="">@lang('Select Size Set')</option>
            @foreach ($sizeSetOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('size_set_id', $item?->size_set_id ?? request()->query('size_set_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="HS Code" name="hs_code_id" width="col-12 col-md-4">
        <select id="hs_code_id" name="hs_code_id" class="form-select {{ $invalid('hs_code_id') }}">
            <option value="">@lang('Select HS Code')</option>
            @foreach ($hsCodeOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('hs_code_id', $item?->hs_code_id ?? request()->query('hs_code_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="UOM" name="uom_id" width="col-12 col-md-4" required>
        <select id="uom_id" name="uom_id" class="form-select {{ $invalid('uom_id') }}" required>
            <option value="">@lang('Select UOM')</option>
            @foreach ($uomOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('uom_id', $item?->uom_id ?? request()->query('uom_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Image" name="image" width="col-12 col-md-6" hint="JPG, PNG or WEBP, up to 4 MB.">
        <input type="file" id="image" name="image" class="form-control {{ $invalid('image') }}" accept=".jpg,.jpeg,.png,.webp">
        @if ($item?->image)
            <div class="d-flex align-items-center gap-3 mt-2">
                <img src="{{ asset('assets/images/style/' . $item->image) }}" alt="" class="img-thumbnail erp-thumb-lg">
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="remove_image" name="remove_image" value="1">
                    <label class="form-check-label" for="remove_image">@lang('Remove this picture')</label>
                </div>
            </div>
        @endif
    </x-form-field>


    @if ($item)
        <x-form-field label="Status" name="status" width="col-12 col-md-4" required>
            <select id="status" name="status" class="form-select {{ $invalid('status') }}" required>
                @foreach (['Active', 'Inactive'] as $option)
                    <option value="{{ $option }}" @selected(old('status', $item->status) === $option)>@lang($option)</option>
                @endforeach
            </select>
        </x-form-field>
    @endif

</x-form-card>
