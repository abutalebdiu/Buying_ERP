@extends('admin.layouts.app',['title'=> 'Templates'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">

    <div class="row gy-4">


        @foreach($templates as $temp)

            <div class="col-xl-4 col-md-6">
                <div class="card">
                    <div class="flex-wrap card-header bg--primary d-flex justify-content-between">
                        <h4 class="text-white card-title"> {{ __(keyToTitle($temp['name'])) }} </h4>
                        @if($general->active_template == $temp['name'])
                        <button type="submit" name="name" value="{{$temp['name']}}" class="btn btn--info">
                            @lang('SELECTED')
                        </button>
                        @else
                        <form action="" method="post">
                            @csrf
                            <button type="submit" name="name" value="{{$temp['name']}}" class="btn btn--success w-100">
                                @lang('SELECT')
                            </button>
                        </form>
                        @endif
                    </div>
                    <div class="card-body">
                        <img src="{{$temp['image']}}" alt="@lang('Template')" class="w-100">
                    </div>
                </div>
            </div>

        @endforeach


        @if($extraTemplates)
            @foreach($extraTemplates as $temp)
                <div class="col-lg-3">
                    <div class="card">
                        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 bg--primary"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-grid"></i></span><div><h5 class="erp-title">{{ __(keyToTitle($temp['name'])) }}</h5></div></div></div>
                        <div class="card-body">
                            <img src="{{$temp['image']}}" alt="@lang('Template')" class="w-100">
                        </div>
                        <div class="card-footer">
                            <a href="{{$temp['url']}}" target="_blank" class="btn btn--primary w-100">@lang('Get This')</a>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif

    </div>
    </div>

@endsection
