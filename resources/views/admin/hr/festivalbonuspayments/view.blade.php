@extends('admin.layouts.app', ['title' => 'Festival Bonus Payments'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Festival Bonus Payments')</h5></div></div>
            <a href="{{ route('admin.festivalbonus.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-list-ul"></i> @lang('Occasions')
            </a>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.festivalbonuspayment.index')" id="bonusPaymentTable" exports date-range
                          placeholder="TNX no, employee or note">
                <div class="col">
                    <select name="festival_bonus_id" class="form-select" aria-label="{{ __('Occasion') }}">
                        <option value="">@lang('All Occasions')</option>
                        @foreach ($festivalbonuses as $bonus)
                            <option value="{{ $bonus->id }}" @selected(request('festival_bonus_id') == $bonus->id)>
                                {{ $bonus->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </x-ajax-table>
        </div>
    </div>

    <x-destroy-confirmation-modal />
    </div>
@endsection
