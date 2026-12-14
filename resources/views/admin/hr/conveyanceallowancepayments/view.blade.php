@extends('admin.layouts.app', ['title' => 'Conveyance Allowance Payment List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">@lang('Conveyance Allowance Payment List')
                <a href="{{ route('admin.conveyanceallowancepayment.create') }}" class="btn btn-primary btn-sm float-end">
                    <i class="fa fa-plus"></i> @lang('New Payment')</a>
            </h6>
        </div>
        <div class="card-body">
            
            <x-ajax-table :url="route('admin.conveyanceallowancepayment.index')" id="conveyancePaymentTable" exports date-range
                          placeholder="Employee, note or account">
            </x-ajax-table>
        </div>
    </div>

    {{-- Delete posts through this; the buttons in the table only set its action. --}}
    <x-destroy-confirmation-modal />
@endsection
