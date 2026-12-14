@extends('admin.layouts.app', ['title' => 'Edit Country'])
@section('panel')
    <div class="row">
        <div class="col-12">
            <form action="{{ route('admin.country.update', $country->id) }}" method="POST"
                enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Edit Country
                            <a href="{{ route('admin.country.index') }}" class="btn btn-primary btn-sm float-end"> <i
                                    class="fa fa-arrow-left"></i> Back Country List</a>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="pb-3 col-md-4">
                                <div class="form-group">
                                    <label class="form-label text-capitalize" for="name">@lang('Name')</label>
                                    <input id="name" class="form-control" type="text" name="name" required
                                        value="{{ $country->name }}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12 col-md-4">
                                <a href="{{ route('admin.country.index') }}"
                                    class="btn btn-outline-info mt-4 float-start">Back</a>
                                <button type="submit" class="btn btn-primary mt-4 float-end">@lang('Submit')
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
