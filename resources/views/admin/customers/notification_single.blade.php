@extends('admin.layouts.app',['title'=> 'Send Notification to '. $user->username])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="row mb-none-30">
        <div class="col-xl-12">
            <div class="card">
                <form action="{{ route('admin.customers.notification.single.send', $user->id) }}" method="POST">
                    @csrf
                    <div class="card-body">
                        <div class="row">
                            <div class="form-group col-md-12">
                                <label for="subject">@lang('Subject') </label>
                                <input id="subject" type="text" class="form-control" placeholder="@lang('Email subject')" name="subject"  required/>
                            </div>
                            <div class="form-group col-md-12">
                                <label for="message">@lang('Message') </label>
                                <textarea id="message" name="message" rows="10" class="form-control nicEdit"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer">
                        <button type="submit" class="btn w-100 h-45 btn--primary">@lang('Submit')</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </div>

@endsection
@push('breadcrumb-plugins')
    <span class="text--primary">@lang('Notification will send via ') @if(gs('en')) <span class="badge badge--warning">@lang('Email')</span> @endif @if(gs('sn')) <span class="badge badge--warning">@lang('SMS')</span> @endif</span>
@endpush
