@extends('admin.layouts.app', ['title' => 'Customer Advance List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Customer Advance list
                <a href="{{ route('admin.customeradvance.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> Add New Customer Advance</a>
            </h6>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.customeradvance.index')" id="customerAdvanceTable" exports date-range
                          placeholder="Customer, note, method or account">
            </x-ajax-table>
        </div>
    </div>
@endsection
