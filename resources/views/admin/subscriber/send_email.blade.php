@extends('admin.layouts.app',['title' => 'Email to Subscribers'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="row">

        <div class="col-xl-12">
            <div class="card">
                <form action="{{ route('admin.subscriber.send.email') }}" method="POST">
                    @csrf
                    <div class="card-body">
                        <div class="row">
                            <div class="mb-3 form-group col-md-12">
                                <label class="form-label" for="subject">@lang('Subject')</label>
                                <input id="subject" type="text" class="form-control" name="subject" required value="{{ old('subject') }}" />
                            </div>
                            <div class="mb-3 form-group col-md-12">
                                <label class="form-label" for="body">@lang('Body')</label>
                                <textarea id="body" name="body" rows="10" class="form-control nicEdit">{{ old('body') }}</textarea>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary w-100">@lang('Submit')</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </div>
@endsection

@push('breadcrumb-plugins')
    <x-back route="{{ route('admin.subscriber.index') }}" />
@endpush
