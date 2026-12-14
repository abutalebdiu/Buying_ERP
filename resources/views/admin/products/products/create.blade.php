@extends('admin.layouts.app', ['title' => 'Add New Product'])
@section('panel')
    <form action="{{ route('admin.product.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">@lang('Add New Product')
                    <a href="{{ route('admin.product.index') }}" class="btn btn-primary btn-sm float-end">
                        <i class="fa fa-arrow-left"></i> @lang('Back to Product List')</a>
                </h5>
            </div>
            <div class="card-body">
                @include('admin.products.products.inc.form', ['product' => null])
            </div>
        </div>
    </form>
@endsection
