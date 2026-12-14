@extends('admin.layouts.app', ['title' => 'Account Balance Transfer list'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Account Balance Transfer list
                <a href="{{ route('admin.accounttransfer.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> Add New Transfer</a>
            </h6>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.accounttransfer.index')" id="accountTransferTable" exports date-range
                          placeholder="Account, method or note">
            </x-ajax-table>
        </div>
    </div>
@endsection
