@extends('admin.layouts.app',['title'=>'Salary Payment History List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Salary Payment History List
                <a href="{{ route('admin.salarypaymenthistory.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="bi bi-plus"></i>Pay Salary</a>
            </h6>
        </div>
        <div class="card-body">
            


            <x-ajax-table :url="route('admin.salarypaymenthistory.index')" id="salaryPaymentTable" exports date-range
                          placeholder="Employee, method or account">
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection
