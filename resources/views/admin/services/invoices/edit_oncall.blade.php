@extends('admin.layouts.app', ['title' => 'Edit One Call Service Invoice'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
<form action="{{ route('admin.serviceinvoice.update', $serviceinvoice->id) }}" method="POST"
    enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-pencil-square"></i></span><div><h5 class="erp-title">Edit One Call Service Invoice</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.serviceinvoice.index') }}"
                        class="btn btn-outline-primary btn-sm "> <i class="bi bi-list"></i> Service Invoice List</a>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-12 col-md-6">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="customer_id">@lang('Customers') <span class="text-danger">*</span></label>
                            <select name="customer_id" id="customer_id" class="form-select" disabled>
                                <option value=""> -- Select -- </option>
                                @foreach ($customers as $item)
                                    <option {{ $serviceinvoice->customer_id == $item->id ? 'selected' : '' }} value="{{ $item->id }}">{{ $item->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div> 
                    <div class="col-12 col-md-6">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="amount">@lang('Amount') <span class="text-danger">*</span></label>                             
                            <input id="amount" type="text" class="form-control" onkeypress="return validateNumber(event)" name="amount" value="{{ $serviceinvoice->amount }}" required>
                        </div>
                    </div> 
                    <div class="col-12 col-md-12">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="note">@lang('Note')</label>
                            <textarea name="note" id="note" class="form-control" required>{{ $serviceinvoice->note  }}</textarea>
                            <input type="hidden" name="type" value="One Call">
                        </div>
                    </div> 
                </div>
                <div class="col-12 col-md-3">
                    <button type="submit" class="btn btn-primary w-100 mt-4">@lang('Submit')
                    </button>
                </div>
            </div>
        </div>
    </form>
    </div>
@endsection
