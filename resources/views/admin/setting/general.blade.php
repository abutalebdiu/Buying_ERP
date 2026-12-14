@extends('admin.layouts.app',['title'=> 'General Setting'])
@section('panel')
    <div class="row mb-none-30">
        <div class="col-lg-12 col-md-12 mb-30">
            <div class="card">
                <div class="card-body">
                    <form action="" method="POST">
                        @csrf
                        <div class="row">
                            <div class="mb-3 col-md-6 col-sm-6">
                                <div class="form-group ">
                                    <label class="form-label" for="site_name"> @lang('Site Title')</label>
                                    <input id="site_name" class="form-control" type="text" name="site_name" required value="{{gs('site_name')}}">
                                </div>
                            </div>
                            <div class="mb-3 col-md-6 col-sm-6">
                                <div class="form-group ">
                                    <label class="form-label" for="phone"> @lang('Phone')</label>
                                    <input id="phone" class="form-control" type="text" name="phone" required value="{{gs('phone')}}">
                                </div>
                            </div>
                            <div class="mb-3 col-md-12 col-sm-12">
                                <div class="form-group ">
                                    <label class="form-label" for="address"> @lang('Address')</label>
                                    <textarea name="address" id="address" class="form-control">{{gs('address')}}</textarea>
                                </div>
                            </div>
                            <div class="mb-3 col-md-6 col-sm-6">
                                <div class="form-group ">
                                    <label class="form-label" for="cur_text">@lang('Currency')</label>
                                    <input id="cur_text" class="form-control" type="text" name="cur_text" required value="{{gs('cur_text')}}">
                                </div>
                            </div>
                            <div class="mb-3 col-md-6 col-sm-6">
                                <div class="form-group ">
                                    <label class="form-label" for="cur_sym">@lang('Currency Symbol')</label>
                                    <input id="cur_sym" class="form-control" type="text" name="cur_sym" required value="{{gs('cur_sym')}}">
                                </div>
                            </div>                             
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary w-100">@lang('Submit')</button>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

 
 
