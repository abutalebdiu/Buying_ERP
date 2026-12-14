@extends('admin.layouts.app', ['title' => 'Expense Category List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">@lang('Expense Category List')
                <a href="{{ route('admin.expensecategory.create') }}" class="btn btn-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> @lang('Add New Category')</a>
            </h5>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.expensecategory.index')" id="expenseCategoryTable"
                          placeholder="Name">
            </x-ajax-table>
        </div>
    </div>

    {{-- Delete posts through this; the buttons in the table only set its action. --}}
    <x-destroy-confirmation-modal />

    @push('breadcrumb-plugins')
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('admin.expensecategory.create') }}" class="btn btn-sm btn-outline-primary">@lang('Add New Expense Category')</a>
        </div>
    @endpush
@endsection
