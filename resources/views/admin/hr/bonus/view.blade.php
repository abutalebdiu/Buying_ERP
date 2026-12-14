@extends('admin.layouts.app',['title'=>'Employee Bonus List'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0">Employee Bonus list
                <a href="{{ route('admin.salarybonussetup.create') }}" class="btn btn-outline-primary btn-sm float-end"> <i
                        class="bi bi-plus"></i> Add New Employee Bonus</a>
            </h6>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.salarybonussetup.index')" id="bonusTable" exports
                          placeholder="Employee or reason">
            </x-ajax-table>
        </div>
    </div>

    {{-- Delete posts through this; the buttons in the table only set its action. --}}
    <x-destroy-confirmation-modal />
@endsection
 