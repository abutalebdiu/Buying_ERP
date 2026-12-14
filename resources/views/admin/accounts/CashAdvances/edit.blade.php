@extends('admin.layouts.app', ['title' => 'Edit Cash Advance'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Cash Advance"
                 :action="route('admin.cashadvance.update', $cashadvance->id)"
                 method="PUT"
                 :back="route('admin.cashadvance.index')"
                 back-label="Cash Advance List"
                 submit="Update"
                 size="col-xl-8">

        <x-form-field label="Name" name="name" required>
            <input class="form-control" type="text" name="name"
                   value="{{ old('name', $cashadvance->name) }}" required>
        </x-form-field>

        <x-form-field label="Name (Bangla)" name="name_bn">
            <input class="form-control" type="text" name="name_bn"
                   value="{{ old('name_bn', $cashadvance->name_bn) }}">
        </x-form-field>

        <x-form-field label="Status" name="status">
            <select name="status" class="form-select">
                @foreach (['Active', 'Inactive'] as $s)
                    <option value="{{ $s }}" @selected(old('status', $cashadvance->status) === $s)>@lang($s)</option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note', $cashadvance->note) }}</textarea>
        </x-form-field>
    </x-form-card>
    </div>
@endsection
