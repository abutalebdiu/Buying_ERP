@extends('admin.layouts.app', ['title' => 'Customer Loan Payment List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Customer Loan Payment list </h6>
        </div>
        <div class="card-body">
            

            <x-ajax-table :url="route('admin.customerloanpayment.index')" id="customerLoanPaymentTable" exports date-range
                          placeholder="Title, note, method or account">
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection
