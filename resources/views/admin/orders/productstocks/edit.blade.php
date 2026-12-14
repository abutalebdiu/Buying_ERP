@extends('admin.layouts.app', ['title' => 'Edit Product Stock'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{--
        This was a copy of the SALE ORDER edit form — 404 lines posting to
        admin.order.update with $order, while ProductStockController passes
        $productstock. It threw "Undefined variable $order", so a stock movement
        could never be corrected.

        A stock adjustment is a movement: a product, a quantity and a direction.
    --}}
    <x-form-card title="Edit Product Stock"
                 :action="route('admin.productstock.update', $productstock->id)"
                 method="PUT"
                 :back="route('admin.productstock.index')"
                 back-label="Product Stock List"
                 submit="Update"
                 size="col-xl-8">

        <x-form-field label="Product" name="product_id" required>
            <select name="product_id" class="form-select select2" required>
                <option value="">@lang('Select Product')</option>
                @foreach (\App\Models\Product\Product::orderBy('name')->get(['id', 'name', 'code']) as $product)
                    <option value="{{ $product->id }}"
                        @selected((string) old('product_id', $productstock->product_id) === (string) $product->id)>
                        {{ $product->name }}@if ($product->code) ({{ $product->code }}) @endif
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Quantity" name="qty" required>
            <input class="form-control" type="number" step="1" min="1" name="qty"
                   value="{{ old('qty', $productstock->qty) }}" required>
        </x-form-field>

        <x-form-field label="Type" name="status">
            <select name="status" class="form-select">
                @foreach (['Plus', 'Minus'] as $s)
                    <option value="{{ $s }}" @selected(old('status', $productstock->status) === $s)>@lang($s)</option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Rate per unit (Tk)" name="unit_cost">
            <input class="form-control" type="number" step="0.0001" min="0" name="unit_cost"
                   value="{{ old('unit_cost', $productstock->unit_cost !== null ? (float) $productstock->unit_cost : '') }}"
                   placeholder="Blank = {{ gs('stock_valuation_basis') === 'purchase_price' ? 'purchase price' : 'FIFO cost' }}">
        </x-form-field>
    </x-form-card>
    </div>
@endsection

@include('components.select2')
