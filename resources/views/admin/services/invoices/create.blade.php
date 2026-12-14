@extends('admin.layouts.app',['title'=>'Add New Service Invoice'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <form action="{{ route('admin.serviceinvoice.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-plus-square"></i></span><div><h5 class="erp-title">Add New Service Invoice</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.serviceinvoice.index') }}"
                        class="btn btn-outline-primary btn-sm "> <i class="bi bi-list"></i> Service Invoice List</a>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-12 col-md-6">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="customer_id">@lang('Customers')</label>
                            <select name="customer_id" id="customer_id" class="form-select select2">
                                <option value=""> -- Select -- </option>
                                @foreach ($customers as $item)
                                    <option value="{{ $item->id }}">{{ $item->company_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="term">@lang('Term') <span
                                    class="text-danger">*</span></label>
                            <select name="term" id="term" class="form-select" required>
                                <option value=""> -- Select -- </option>
                                <option value="Monthly">Monthly</option>
                                <option value="Yearly">Yearly</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="month_id">@lang('Month') <span
                                    class="text-danger">*</span></label>
                            <select name="month_id" id="month_id" class="form-select" required>
                                <option value=""> -- Select -- </option>
                                @foreach ($months as $item)
                                    <option value="{{ $item->id }}">{{ $item->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="form-group py-2">
                            <label class="form-label text-capitalize" for="year_id">@lang('Year') <span
                                    class="text-danger">*</span></label>
                            <select name="year_id" id="year_id" class="form-select" required>
                                <option value=""> -- Select -- </option>
                                @foreach ($years as $year)
                                    <option value="{{ $year->id }}">{{ $year->name }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="type" value="Monthy">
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

@include('components.select2')
