@extends('admin.layouts.app', ['title' => 'Supplier Due Payment List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Supplier Due Payment list
                <a href="{{ route('admin.supplierduepayment.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> Add New Supplier Due Payment</a>
            </h6>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.supplierduepayment.index')" id="supplierDuePaymentTable" exports date-range
                          placeholder="Supplier, note, method or account">
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection
