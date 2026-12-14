@extends('admin.layouts.app', ['title' => 'Edit Product'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <form action="{{ route('admin.product.update', $product->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-pencil-square"></i></span><div><h5 class="erp-title">@lang('Edit Product')</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.product.index') }}" class="btn btn-primary btn-sm ">
                        <i class="fa fa-arrow-left"></i> @lang('Back to Product List')</a>
                </div>
            </div>
            <div class="card-body">
                @include('admin.products.products.inc.form', ['product' => $product])
            </div>
        </div>
    </form>
    </div>
@endsection
