@extends('admin.layouts.app', ['title' => 'Cash Advance Balance List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">@lang('Cash Advance Balance List')
                <a href="{{ route('admin.depositcashadvance.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> @lang('New Cash Advance')</a>
            </h6>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.depositcashadvance.index')" id="depositCashAdvanceTable" exports date-range
                          placeholder="Cash advance, note, method or account">
            </x-ajax-table>
        </div>
    </div>

    {{-- Delete posts through this; the buttons in the table only set its action. --}}
    <x-destroy-confirmation-modal />
@endsection

@include('admin.partials.select2_init')
