@extends('admin.layouts.app', ['title' => $label . ' Settlement List'])
@section('panel')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0">{{ __($label . ' Settlement List') }}</h6>
            <a href="{{ route($prefix . '.create') }}" class="btn btn-outline-primary btn-sm">
                <i class="fa fa-plus"></i> @lang('New Settlement')
            </a>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route($prefix . '.index')" id="settlementTable" exports date-range
                          placeholder="Tnx no, name or note">
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection
