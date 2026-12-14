@extends('admin.layouts.app', ['title' => 'Supplier Payment list'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Supplier Payment List
                <a href="{{ route('admin.purchase.index') }}" class="btn btn-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> Pay a Purchase</a>
            </h5>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.ordersupplierpayment.index')" id="orderSupplierPaymentTable" exports date-range
                          placeholder="Supplier, order no or note">
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection
