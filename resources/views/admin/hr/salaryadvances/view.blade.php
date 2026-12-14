@extends('admin.layouts.app', ['title' => 'Salary Advance List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Salary Advance list
                <a href="{{ route('admin.salaryadvance.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="bi bi-plus"></i> Add New Salary Advance</a>
            </h6>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.salaryadvance.index')" id="salaryAdvanceTable" exports date-range
                          placeholder="Employee, note or account">
            </x-ajax-table>
        </div>
    </div>

    {{-- Delete posts through this; the buttons in the table only set its action. --}}
    <x-destroy-confirmation-modal />
@endsection
