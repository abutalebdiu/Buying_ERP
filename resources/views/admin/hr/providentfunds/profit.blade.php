@extends('admin.layouts.app', ['title' => 'Credit Provident Fund Profit'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Credit Provident Fund Profit"
                 :action="route('admin.providentfund.profit.store')"
                 :back="route('admin.providentfund.members')" backLabel="Members"
                 submit="Credit Profit" size="col-xl-8">

        <div class="col-12">
            <div class="alert alert-info mb-0">
                <i class="bi bi-info-circle"></i>
                @lang('The rate is applied to each member\'s current balance and credited to their fund. Members with no balance are skipped, and a year already credited is not credited again.')
            </div>
        </div>

        <x-form-field label="Financial Year" name="year_id" required>
            <select name="year_id" id="year_id" class="form-select" required>
                <option value="">@lang('Select Year')</option>
                @foreach ($years as $year)
                    <option value="{{ $year->id }}" @selected((string) old('year_id') === (string) $year->id)>
                        {{ $year->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Posting Date" name="date" required>
            <input type="date" name="date" id="date" class="form-control"
                   value="{{ old('date', date('Y-m-d')) }}" required>
        </x-form-field>

        <x-form-field label="Profit Rate (%)" name="rate" required
                      hint="Defaults to the rate set in Rules.">
            <input type="number" step="0.01" min="0" max="100" name="rate" id="rate" class="form-control"
                   value="{{ old('rate', $rate) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note">
            <input type="text" name="note" id="note" class="form-control" value="{{ old('note') }}"
                   placeholder="{{ __('e.g. Annual profit 2026') }}">
        </x-form-field>

    </x-form-card>
    </div>
@endsection
