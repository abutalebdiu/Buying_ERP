@extends('admin.layouts.app', ['title' => 'Country List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Country List
                <a href="{{ route('admin.country.create') }}" class="btn btn-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> Add Country </a>
            </h5>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.country.index')" id="countryTable"
                          placeholder="Name">
            </x-ajax-table>
        </div>
    </div>
@endsection
