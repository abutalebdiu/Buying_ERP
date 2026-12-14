@extends('admin.layouts.app', ['title' => 'Edit One Call Service Invoice'])
@section('panel')
<form action="{{ route('admin.serviceinvoice.update', $serviceinvoice->id) }}" method="POST"
    enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Edit One Call Service Invoice <a href="{{ route('admin.serviceinvoice.index') }}"
                        class="btn btn-outline-primary btn-sm float-end"> <i class="bi bi-list"></i> Service Invoice List</a>
                </h6>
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
@endsection
