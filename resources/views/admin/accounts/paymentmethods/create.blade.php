@extends('admin.layouts.app', ['title' => 'Add New Payment Method'])

@section('panel')
    <x-form-card title="Add New Payment Method"
                 :action="route('admin.paymentmethod.store')"
                 :back="route('admin.paymentmethod.index')"
                 back-label="Payment Method List"
                 size="col-xl-6">

        <x-form-field label="Name" name="name" width="col-12" required>
            <input class="form-control" type="text" name="name" value="{{ old('name') }}" required>
        </x-form-field>
    </x-form-card>
@endsection
