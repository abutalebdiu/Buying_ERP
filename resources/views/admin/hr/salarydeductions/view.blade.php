@extends('admin.layouts.app',['title'=>'Salary Deduction List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Salary Deduction list
                <a href="{{ route('admin.salarydeduction.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="bi bi-plus"></i> Add New Salary Deduction</a>
            </h6>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.salarydeduction.index')" id="salaryDeductionTable" exports date-range
                          placeholder="Employee or note">
            </x-ajax-table>
        </div>
    </div>

    {{-- Delete posts through this; the buttons in the table only set its action. --}}
    <x-destroy-confirmation-modal />
@endsection
