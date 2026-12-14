@extends('admin.layouts.app', ['title' => 'Return Cash Advance Account List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Return Cash Advance Account List
                <a href="{{ route('admin.returncashadvance.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> Add New</a>
            </h6>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.returncashadvance.index')" id="returnCashAdvanceTable" exports date-range
                          placeholder="Cash advance, note, method or account">
            </x-ajax-table>
        </div>
    </div>
@endsection
