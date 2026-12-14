@extends('admin.layouts.app', ['title' => 'Purchese Return list'])
@section('panel')
    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <h6 class="mb-0 text-capitalize">
                Purchase Return List
            </h6>
            <div></div>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.purchasereturn.index')" id="purchaseReturnTable" exports date-range
                          placeholder="Purchase id or supplier">
            </x-ajax-table>
            </div>
        </div>


        <x-destroy-confirmation-modal />
    @endsection
