@extends('admin.layouts.app', ['title' => 'Product list'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Product List')</h5></div></div>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.product.index')" id="productTable" exports
                          placeholder="Name, code, category or brand">
                <div class="col">
                    <select name="product_category_id" class="form-control" aria-label="{{ __('Category') }}">
                        <option value="">@lang('All Categories')</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('product_category_id') == $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col">
                    <select name="product_brand_id" class="form-control" aria-label="{{ __('Brand') }}">
                        <option value="">@lang('All Brands')</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->id }}" @selected(request('product_brand_id') == $brand->id)>
                                {{ $brand->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </x-ajax-table>
        </div>
    </div>

    @if (adminCan('admin.product.upload'))
        <div class="modal fade" id="uploadModal" tabindex="-1" aria-labelledby="uploadModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <form action="{{ route('admin.product.upload') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="uploadModalLabel">@lang('Upload Products')</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <label for="csvfile" class="form-label">@lang('Product File')</label>
                            <input type="file" id="csvfile" name="csvfile" class="form-control" accept=".xlsx,.xls,.csv" required>
                            <small class="text-muted">
                                @lang('Use the columns of the example file. Product Name and Category ID are required. Nothing is saved if any row is wrong.')
                            </small>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">@lang('Close')</button>
                            <button type="submit" class="btn btn-primary">@lang('Upload')</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <x-destroy-confirmation-modal />
    </div>
@endsection

@push('breadcrumb-plugins')
    @if (adminCan('admin.product.upload'))
        <a href="{{ asset('assets/admin/documents/products/ProductImport.xlsx') }}"
           class="btn btn-outline-primary btn-sm" download>
            <i class="bi bi-download"></i> @lang('Example File')
        </a>
        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadModal">
            <i class="bi bi-upload"></i> @lang('Product Upload')
        </button>
    @endif
    @if (adminCan('admin.product.create'))
        <a href="{{ route('admin.product.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg"></i> @lang('Add New Product')
        </a>
    @endif
@endpush
