@extends('admin.layouts.app',['title'=> 'Logo & Favicon'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="row mb-none-30">
        <div class="col-md-12 mb-30">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-gear"></i></span><div><h5 class="erp-title">@lang('Logo & Favicon')</h5></div></div>
            </div>
            <div class="card-body">
                    <form action="" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3 row justify-content-center">
                            <div class="mb-3 form-group col-md-4">
                                <label class="form-label"> @lang('Logo Dark')</label>
                                <x-image-uploader name="logo_dark" :imagePath="siteLogo('dark') . '?' . time()" :size="false" class="w-100" id="uploadLogo" :required="false" :darkMode="true"/>
                            </div>
                            <div class="mb-3 form-group col-md-4">
                                <label class="form-label"> @lang('Logo White')</label>
                                <x-image-uploader name="logo" :imagePath="siteLogo() . '?' . time()" :size="false" class="w-100" id="uploadLogo" :required="false" />
                            </div>
                            <div class="mb-3 form-group col-md-4">
                                <label class="form-label"> @lang('Favicon')</label>
                                <x-image-uploader name="favicon" :imagePath="siteFavicon() . '?' . time()" :size="false" class="w-100" id="uploadFavicon" :required="false" />
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 h-45">@lang('Submit')</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    </div>
@endsection
