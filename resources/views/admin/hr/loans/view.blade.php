@extends('admin.layouts.app',['title'=>'Employee Loan List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Employee Loan List
                <a href="{{ route('admin.loan.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="bi bi-plus"></i> Add New Loan</a>
            </h6>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.loan.index')" id="loanTable" exports date-range
                          placeholder="Employee, note or account">
            </x-ajax-table>
        </div>
    </div>
@endsection
