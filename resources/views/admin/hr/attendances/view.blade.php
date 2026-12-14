@extends('admin.layouts.app', ['title' => 'Attendance list'])
@section('panel')
   
    <div class="card">
        <div class="card-header">
            <h4 class="mb-0">
                Attendance List
                <a href="{{ route('admin.attendance.create') }}" class="btn btn-sm btn-outline-primary float-end">Add New Attendance
                </a>
            </h4>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.attendance.index')" id="attendanceTable" exports date-range
                          placeholder="Employee or status">
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection
