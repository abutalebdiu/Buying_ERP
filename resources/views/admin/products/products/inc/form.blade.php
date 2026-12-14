{{--
    The fields of a product, for adding and editing. The rules shown here mirror
    ProductController::rules(), which is what actually enforces them.

    Expects: $product (null when adding)
--}}
@php
    $value   = fn (string $field) => old($field, $product?->$field);
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
@endphp

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <i class="bi bi-exclamation-triangle"></i> @lang('Please correct the highlighted fields.')
    </div>
@endif

<div class="row g-3">
    <x-form-field label="Product Code" name="code" width="col-12 col-md-3">
        <input type="text" name="code" class="form-control {{ $invalid('code') }}" value="{{ $value('code') }}" maxlength="255">
    </x-form-field>

    <x-form-field label="Product Name" name="name" width="col-12 col-md-6" required>
        <input type="text" name="name" class="form-control {{ $invalid('name') }}" value="{{ $value('name') }}"
               maxlength="255" required>
    </x-form-field>

    <x-form-field label="Category" name="product_category_id" width="col-12 col-md-3" required>
        <select name="product_category_id" class="form-control {{ $invalid('product_category_id') }}" required>
            <option value="">@lang('Select Category')</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected($value('product_category_id') == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </x-form-field>

    <x-form-field label="Brand" name="product_brand_id" width="col-12 col-md-3">
        <select name="product_brand_id" class="form-control {{ $invalid('product_brand_id') }}">
            <option value="">@lang('Select Brand')</option>
            @foreach ($brands as $brand)
                <option value="{{ $brand->id }}" @selected($value('product_brand_id') == $brand->id)>{{ $brand->name }}</option>
            @endforeach
        </select>
    </x-form-field>

    <x-form-field label="Item Type" name="item_type" width="col-12 col-md-3" required hint="Fabric, trims and accessories can go into a BOM.">
        <select name="item_type" class="form-control {{ $invalid('item_type') }}" required>
            @foreach ($itemTypes as $key => $label)
                <option value="{{ $key }}" @selected(($value('item_type') ?? 'finished') === $key)>@lang($label)</option>
            @endforeach
        </select>
    </x-form-field>

    <x-form-field label="Unit (UOM)" name="uom_id" width="col-12 col-md-3">
        <select name="uom_id" class="form-control {{ $invalid('uom_id') }}">
            <option value="">@lang('Select Unit')</option>
            @foreach ($uoms as $uom)
                <option value="{{ $uom->id }}" @selected($value('uom_id') == $uom->id)>{{ $uom->code }}</option>
            @endforeach
        </select>
    </x-form-field>

    <x-form-field label="HS Code" name="hs_code_id" width="col-12 col-md-3">
        <select name="hs_code_id" class="form-control {{ $invalid('hs_code_id') }}">
            <option value="">@lang('Select HS Code')</option>
            @foreach ($hsCodes as $hs)
                <option value="{{ $hs->id }}" @selected($value('hs_code_id') == $hs->id)>{{ $hs->code }}</option>
            @endforeach
        </select>
    </x-form-field>

    <x-form-field label="SKU" name="sku" width="col-12 col-md-3">
        <input type="text" name="sku" class="form-control {{ $invalid('sku') }}" value="{{ $value('sku') }}" maxlength="191">
    </x-form-field>

    <x-form-field label="Purchase Price" name="purchase_price" width="col-12 col-md-3">
        <input type="number" name="purchase_price" class="form-control {{ $invalid('purchase_price') }}"
               value="{{ $value('purchase_price') }}" min="0" max="999999999" step="0.01" placeholder="0.00">
    </x-form-field>

    <x-form-field label="Sale Price" name="sale_price" width="col-12 col-md-3">
        <input type="number" name="sale_price" class="form-control {{ $invalid('sale_price') }}"
               value="{{ $value('sale_price') }}" min="0" max="999999999" step="0.01" placeholder="0.00">
    </x-form-field>

    @if ($product)
        <x-form-field label="Opening Stock Quantity" name="" width="col-12 col-md-3"
                      hint="Correct stock with a stock adjustment.">
            <input type="number" id="opening_qty" class="form-control" value="{{ $product->qty }}" disabled
                   aria-label="@lang('Opening Stock Quantity')">
        </x-form-field>
    @else
        <x-form-field label="Opening Stock Quantity" name="" width="col-12 col-md-3"
                      hint="A new product starts with no stock. Record stock as a purchase or a stock adjustment.">
            <input type="number" id="opening_qty" class="form-control" value="0" disabled
                   aria-label="@lang('Opening Stock Quantity')">
        </x-form-field>
    @endif

    <x-form-field label="Country" name="country_id" width="col-12 col-md-3" required>
        <select name="country_id" class="form-control {{ $invalid('country_id') }}" required>
            <option value="">@lang('Select Country')</option>
            @foreach ($countries as $country)
                <option value="{{ $country->id }}" @selected($value('country_id') == $country->id)>{{ $country->name }}</option>
            @endforeach
        </select>
    </x-form-field>

    <x-form-field label="Image" name="image" width="col-12 col-md-6"
                  hint="JPG, PNG or WEBP, up to 4 MB.">
        <input type="file" name="image" class="form-control {{ $invalid('image') }}" accept=".jpg,.jpeg,.png,.webp">
    </x-form-field>

    <div class="col-12 d-flex flex-wrap gap-3 align-items-end">
        <img id="imagePreview" src="{{ $product?->imageUrl() }}" alt="@lang('Product picture')"
             class="img-thumbnail {{ $product?->imageUrl() ? '' : 'd-none' }}" style="max-height: 160px; max-width: 220px">
        @if ($product?->imageUrl())
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="remove_image" name="remove_image" value="1">
                <label class="form-check-label" for="remove_image">@lang('Remove this picture')</label>
            </div>
        @endif
    </div>

    <div class="col-12 d-flex gap-2 justify-content-between mt-4">
        <a href="{{ route('admin.product.index') }}" class="btn btn-outline-info">@lang('Back')</a>
        <button type="submit" class="btn btn-primary">@lang('Submit')</button>
    </div>
</div>

@push('script')
<script>
    // Show the chosen picture before it is saved.
    (function () {
        'use strict';

        var preview = document.getElementById('imagePreview');
        var input = document.querySelector('input[type=file][name=image]');
        var saved = preview.getAttribute('src');

        input.addEventListener('change', function () {
            var file = input.files[0];
            var src = file ? URL.createObjectURL(file) : saved;

            preview.setAttribute('src', src || '');
            preview.classList.toggle('d-none', !src);
        });
    })();
</script>
@endpush
