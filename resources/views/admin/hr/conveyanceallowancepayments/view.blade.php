@extends('admin.layouts.app', ['title' => 'Conveyance Allowance Payment List'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Conveyance Allowance Payment List')</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.conveyanceallowancepayment.create') }}" class="btn btn-primary btn-sm ">
                    <i class="fa fa-plus"></i> @lang('New Payment')</a>
                </div>
        </div>
        <div class="card-body">
            
            <x-ajax-table :url="route('admin.conveyanceallowancepayment.index')" id="conveyancePaymentTable" exports date-range
                          placeholder="Employee, note or account">
            </x-ajax-table>
        </div>
    </div>

    {{-- Delete posts through this; the buttons in the table only set its action. --}}
    <x-destroy-confirmation-modal />
    </div>
@endsection
