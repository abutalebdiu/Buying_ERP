@extends('admin.layouts.app',['title'=> 'GDPR Cookie'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
<div class="row mb-none-30">
    <div class="col-lg-12">
        <div class="card">
            <form action="" method="post">
                @csrf
                <div class="card-body">
                  <div class="row">
                    <div class="col-md-3">
                      <div class="mb-3 form-group">
                        <label class="form-label">@lang('Status')</label>
                        <input type="checkbox" data-width="100%" data-height="50" data-onstyle="success" data-offstyle="danger" data-bs-toggle="toggle" data-on="@lang('Enable')" data-off="@lang('Disabled')" @if(@$cookie->data_values->status) checked @endif name="status">
                      </div>
                    </div>
                  </div>
                    <div class="mb-3 form-group">
                      <label class="form-label" for="short_desc">@lang('Short Description')</label>
                        <textarea id="short_desc" class="form-control" rows="5" required name="short_desc">{{ @$cookie->data_values->short_desc }}</textarea>
                    </div>
                    <div class="mb-3 form-group">
                      <label class="form-label" for="description">@lang('Description')</label>
                        {{-- Escaped, not echoed: a `</textarea>` in the stored content would
                             otherwise close the box and put the rest of it on the page. The
                             browser hands the original HTML back on submit either way. --}}
                        <textarea id="description" class="form-control nicEdit" rows="10" name="description">{{ @$cookie->data_values->description }}</textarea>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary w-100 h-45">@lang('Submit')</button>
                </div>
            </form>
        </div>
    </div>
</div>
    </div>
@endsection
