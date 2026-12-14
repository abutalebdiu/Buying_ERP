@extends('admin.layouts.app',['title'=> 'Maintenance Mode'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <form action="" method="post">
                @csrf
                <div class="card-body">
                  <div class="row">
                    <div class="col-md-3">
                      <div class="mb-3 form-group">
                        <label class="form-label">@lang('Status')</label>
                        <input type="checkbox" data-width="100%" data-height="50" data-onstyle="success" data-offstyle="danger" data-bs-toggle="toggle" data-on="@lang('Enable')" data-off="@lang('Disabled')" @if(@$general->maintenance_mode) checked @endif name="status">
                      </div>
                    </div>
                  </div>
                    <div class="mb-3 form-group">
                      <label class="form-label" for="description">@lang('Description')</label>
                        {{-- Escaped, not echoed — see the note on the cookie screen. --}}
                        <textarea id="description" class="form-control nicEdit" rows="10" name="description">{{ @$maintenance->data_values->description }}</textarea>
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
