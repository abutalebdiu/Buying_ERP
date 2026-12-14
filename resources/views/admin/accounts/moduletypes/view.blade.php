@extends('admin.layouts.app', ['title' => 'Module Type list'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Module Type list
                <a href="{{ route('admin.moduletype.create') }}" class="btn btn-primary btn-sm float-end"><i
                        class="fa fa-plus"></i> Add
                    Module</a>
            </h6>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.moduletype.index')" id="moduleTypeTable"
                          placeholder="Name or short code">
            </x-ajax-table>
        </div>
    </div>
@endsection
