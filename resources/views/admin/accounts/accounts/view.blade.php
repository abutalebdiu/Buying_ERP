@extends('admin.layouts.app', ['title' => 'Account list'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Account list
                <a href="{{ route('admin.account.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> Add New Account</a>
            </h6>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.account.index')" id="accountTable" exports
                          placeholder="Title, account name, number or branch">
            </x-ajax-table>
        </div>
    </div>
@endsection
