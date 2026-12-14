@extends('admin.layouts.app', ['title' => 'Payment Method list'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Payment Method list
                <a href="{{ route('admin.paymentmethod.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> Add New Payment Method</a>
            </h6>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.paymentmethod.index')" id="paymentMethodTable"
                          placeholder="Name">
            </x-ajax-table>
        </div>
    </div>
@endsection
