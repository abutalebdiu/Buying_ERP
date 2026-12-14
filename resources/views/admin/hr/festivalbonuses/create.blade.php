@extends('admin.layouts.app', ['title' => 'Add Festival Bonus'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Add Festival Bonus"
                 :action="route('admin.festivalbonus.store')"
                 :back="route('admin.festivalbonus.index')"
                 back-label="Festival Bonus List"
                 size="col-xl-8">

        <x-form-field label="Occasion Name" name="name" required
                      hint="For example: Eid-ul-Fitr 2026">
            <input class="form-control" type="text" name="name" value="{{ old('name') }}" required>
        </x-form-field>

        <x-form-field label="Bonus Date" name="date" required
                      hint="Service length is measured up to this date">
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', date('Y-m-d')) }}" required>
        </x-form-field>

        <x-form-field label="Percentage of Salary" name="percentage" required
                      hint="Each eligible employee gets this share of their salary">
            <div class="input-group">
                <input class="form-control" type="number" step="0.01" min="0" name="percentage"
                       value="{{ old('percentage', 50) }}" required>
                <span class="input-group-text">%</span>
            </div>
        </x-form-field>

        <x-form-field label="Posting Date" name="posting_date">
            <input class="form-control" type="date" name="posting_date" value="{{ old('posting_date') }}">
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note') }}</textarea>
        </x-form-field>

        <div class="col-12">
            <div class="alert alert-info mb-0">
                <i class="bi bi-info-circle"></i>
                @lang('Only employees marked bonus-eligible and still active are included. Anyone with less than a year of service earns one twelfth of the bonus for each completed month.')
            </div>
        </div>
    </x-form-card>
    </div>
@endsection
