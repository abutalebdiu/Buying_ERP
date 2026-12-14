@extends('admin.layouts.app', ['title' => 'Purchase Return Payment List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">@lang('Purchase Return Payment List')
                <a href="{{ route('admin.purchasereturnpayment.create') }}" class="btn btn-primary btn-sm float-end">
                    <i class="fa fa-plus"></i> @lang('New Return Payment')</a>
            </h5>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.purchasereturnpayment.index')" id="purchaseReturnPaymentTable" exports date-range
                          placeholder="Supplier, order no or note">
            </x-ajax-table>
        </div>
    </div>

    {{-- Delete posts through this; the buttons in the table only set its action. --}}
    <x-destroy-confirmation-modal />
@endsection
