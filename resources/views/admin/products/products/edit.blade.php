@extends('admin.layouts.app', ['title' => 'Edit Product'])
@section('panel')
    <form action="{{ route('admin.product.update', $product->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">@lang('Edit Product')
                    <a href="{{ route('admin.product.index') }}" class="btn btn-primary btn-sm float-end">
                        <i class="fa fa-arrow-left"></i> @lang('Back to Product List')</a>
                </h5>
            </div>
            <div class="card-body">
                @include('admin.products.products.inc.form', ['product' => $product])
            </div>
        </div>
    </form>
@endsection
