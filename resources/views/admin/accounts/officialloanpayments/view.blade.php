@extends('admin.layouts.app', ['title' => 'Official Loan Payment List'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">Official Loan Payment list</h5></div></div>
        </div>
        <div class="card-body">
            

            <x-ajax-table :url="route('admin.officialloanpayment.index')" id="officialLoanPaymentTable" exports date-range
                          placeholder="Title, note, method or account">
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
    </div>
@endsection
