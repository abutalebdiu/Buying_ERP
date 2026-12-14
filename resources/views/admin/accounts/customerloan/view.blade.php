@extends('admin.layouts.app', ['title' => 'Official Loan List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Customer Loan List
                <a href="{{ route('admin.customerloan.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="bi bi-plus"></i> Add New Customer Loan</a>
            </h6>
        </div>
        <div class="card-body">

            

            <x-ajax-table :url="route('admin.customerloan.index')" id="customerLoanTable" exports date-range
                          placeholder="Title, note, method or account">
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection
