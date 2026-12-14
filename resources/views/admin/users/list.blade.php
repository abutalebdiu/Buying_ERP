@extends('admin.layouts.app', ['title' => @$title])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">{{ $title ?? 'Supplier List' }}
                <a href="{{ route('admin.suppliers.create') }}" class="btn btn-outline-primary btn-sm float-end"><i
                        class="fa fa-plus"></i> Add New
                    Supplier</a>
            </h5>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route($listRoute ?? 'admin.suppliers.all')" id="supplierTable" exports
                          placeholder="Company, name, email, phone or address">
            </x-ajax-table>
        </div>
        {{-- Pagination lives inside the ajax partial now, so it reloads with the
             table instead of going stale after a filter. --}}
    </div>
@endsection
