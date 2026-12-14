@extends('admin.layouts.app', ['title' => 'Official Loan Payment List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Official Loan Payment list </h6>
        </div>
        <div class="card-body">
            

            <x-ajax-table :url="route('admin.officialloanpayment.index')" id="officialLoanPaymentTable" exports date-range
                          placeholder="Title, note, method or account">
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection
