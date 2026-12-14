@extends('admin.layouts.app', ['title' => 'Withdrawals List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Withdrawal List
                <a href="{{ route('admin.withdrawal.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> Add New Withdrawal</a>
            </h6>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.withdrawal.index')" id="withdrawalTable" exports date-range
                          placeholder="Tnx no, note, method or account">
            </x-ajax-table>
        </div>
    </div>
@endsection
