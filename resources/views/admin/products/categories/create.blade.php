@extends('admin.layouts.app', ['title' => 'Add New Product Category'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="row">
        <div class="col-12">
            <form action="{{ route('admin.productcategory.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="card">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-plus-square"></i></span><div><h5 class="erp-title">Add New Category</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.productcategory.index') }}" class="btn btn-primary btn-sm "> <i
                                    class="fa fa-arrow-left"></i> back Category List</a>
                </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="pb-3 col-md-4">
                                <div class="form-group">
                                    <label class="form-label text-capitalize" for="name">@lang('Name')</label>
                                    <input id="name" class="form-control" type="text" name="name" required
                                        value="{{ old('name') }}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12 col-md-4">
                                <a href="{{ route('admin.productcategory.index') }}"
                                    class="btn btn-outline-info mt-4 float-start">Back</a>
                                <button type="submit" class="btn btn-primary mt-4 float-end">@lang('Submit')
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
    </div>
@endsection
