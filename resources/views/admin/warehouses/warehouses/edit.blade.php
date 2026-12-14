@extends('admin.layouts.app', ['title' => 'Edit Warehouse'])
@section('panel')
    <form action="{{ route('admin.warehouse.update', $warehouse->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Edit Warehouse
                    <a href="{{ route('admin.warehouse.index') }}" class="btn btn-sm btn-outline-primary float-end"> <i
                            class="fa fa-list"></i>Warehouse List
                    </a>
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-12 col-md-4 mb-3">
                        <div class="form-group">
                            <label  for="name">Name</label>
                            <input id="name" type="text" name="name" value="{{ old('name', $warehouse->name) }}" class="form-control name @error('name') is-invalid @enderror" maxlength="255" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="col-12 col-md-4 mb-3">
                        <div class="form-group">
                            <label  for="mobile">Mobile</label>
                            <input id="mobile" type="text" name="mobile" value="{{ $warehouse->mobile }}"
                                class="form-control mobile">
                        </div>
                    </div>
                    <div class="col-12 col-md-4 mb-3">
                        <div class="form-group">
                            <label  for="email">Email</label>
                            <input id="email" type="email" name="email" value="{{ $warehouse->email }}" class="form-control email">
                        </div>
                    </div>
                    @include('admin.warehouses.warehouses.inc.stock-fields')
                    <div class="col-12 col-md-12 mb-3">
                        <div class="form-group">
                            <label  for="address">Address</label>
                            <textarea name="address" id="address" class="form-control">{{ $warehouse->address }}</textarea>
                        </div>
                    </div>
                    <div class="col-12 col-md-4 mb-3">
                        <div class="form-group">
                            <label  for="contact_person_name">Contact Name</label>
                            <input id="contact_person_name" type="text" name="contact_person_name" value="{{ $warehouse->contact_person_name }}"
                                class="form-control contact_person_name">
                        </div>
                    </div>
                    <div class="col-12 col-md-4 mb-3">
                        <div class="form-group">
                            <label  for="contact_person_mobile">Contact Mobile</label>
                            <input id="contact_person_mobile" type="text" name="contact_person_mobile"
                                value="{{ $warehouse->contact_person_mobile }}" class="form-control contact_person_mobile">
                        </div>
                    </div>
                    <div class="col-12">
                        <a href="{{ route('admin.warehouse.index') }}" class="btn btn-outline-info float-start">Back</a>
                        <button type="submit" class="btn btn-primary float-end">@lang('Submit')
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
