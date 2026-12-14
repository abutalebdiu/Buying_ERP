@extends('admin.layouts.app', ['title' => 'Assets list'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">@lang('Assets List')
                <a href="{{ route('admin.asset.create') }}" class="btn btn-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> @lang('Add New Asset')</a>
            </h5>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.asset.index')" id="assetTable" exports
                          placeholder="Title">
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection
