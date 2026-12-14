@extends('admin.layouts.app', ['title' => 'Email Domain Config'])
@section('panel')
    <div class="container-fluid">
        <div class="pb-2 mb-2 page-breadcrumb d-flex align-items-center border-bottom">
            <div class="ms-auto">
                <a href="{{ route('admin.setting.createEmail') }}" type="button" class="btn btn-primary btn-sm"> <i
                        class="bi bi-plus-circle"></i> @lang('Add Email Config')</a>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <x-ajax-table :url="route('admin.domainconfig.index')" id="domainConfigTable"
                          placeholder="Title, domain or email">
            </x-ajax-table>
            </div>
        </div>
    </div>
@endsection
