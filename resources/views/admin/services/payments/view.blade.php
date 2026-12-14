@extends('admin.layouts.app',['title'=>'Service Payment History List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Service Payment History List
                <a href="{{ route('admin.serviceinvoicepayment.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="bi bi-plus"></i>Receive Service Payment</a>
            </h6>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.serviceinvoicepayment.index')" id="serviceInvoicePaymentTable" exports date-range
                          placeholder="Customer, note, method or account">
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection
