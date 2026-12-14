@extends('admin.layouts.app', ['title' => 'Edit Festival Bonus'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Festival Bonus"
                 :action="route('admin.festivalbonus.update', $festivalbonus->id)"
                 method="PUT"
                 :back="route('admin.festivalbonus.index')"
                 back-label="Festival Bonus List"
                 submit="Update"
                 size="col-xl-8">

        <x-form-field label="Occasion Name" name="name" required>
            <input class="form-control" type="text" name="name"
                   value="{{ old('name', $festivalbonus->name) }}" required>
        </x-form-field>

        <x-form-field label="Bonus Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $festivalbonus->date) }}" required>
        </x-form-field>

        <x-form-field label="Percentage of Salary" name="percentage" required>
            <div class="input-group">
                <input class="form-control" type="number" step="0.01" min="0" name="percentage"
                       value="{{ old('percentage', $festivalbonus->percentage) }}" required>
                <span class="input-group-text">%</span>
            </div>
        </x-form-field>

        <x-form-field label="Posting Date" name="posting_date">
            <input class="form-control" type="date" name="posting_date"
                   value="{{ old('posting_date', $festivalbonus->posting_date) }}">
        </x-form-field>

        <x-form-field label="Status" name="status">
            <select name="status" class="form-select">
                @foreach (['Active', 'Inactive'] as $s)
                    <option value="{{ $s }}" @selected(old('status', $festivalbonus->status) === $s)>@lang($s)</option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note', $festivalbonus->note) }}</textarea>
        </x-form-field>

        <div class="col-12">
            <div class="alert alert-warning mb-0">
                <i class="bi bi-exclamation-triangle"></i>
                @lang('Changing the rate does not restate the sheet on its own — run Generate again. Lines that have already been paid are never restated.')
            </div>
        </div>
    </x-form-card>
    </div>
@endsection
