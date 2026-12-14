@extends('admin.layouts.app', ['title' => 'Cash Advances List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0"> Cash Advances List
                <a href="{{ route('admin.cashadvance.create') }}" class="btn btn-primary btn-sm float-end"><i
                        class="fa fa-plus"></i> Add Cash Advance Account</a>
                </a>
            </h6>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.cashadvance.index')" id="cashAdvanceTable" exports
                          placeholder="Name">
            </x-ajax-table>
        </div>
    </div>
@endsection
