@extends('admin.layouts.app', ['title' => 'Deposit List'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Deposit List')</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.deposit.create') }}" class="btn btn-outline-primary btn-sm "> <i
                        class="fa fa-plus"></i> @lang('Add New Deposit')</a>
                </div>
        </div>
        <div class="card-body">

            <x-ajax-table :url="route('admin.deposit.index')" id="depositTable" exports date-range
                          placeholder="TNX no, note, method or account">
                <div class="col">
                    <select class="form-select select2-filter" name="account_id" aria-label="{{ __('Account') }}"
                            data-placeholder="@lang('All Accounts')">
                        <option value="">@lang('All Accounts')</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected(request('account_id') == $account->id)>
                                {{ $account->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </x-ajax-table>

        </div>
    </div>

    {{-- Delete posts through this; the buttons in the table only set its action. --}}
    <x-destroy-confirmation-modal />
    </div>
@endsection

@include('admin.partials.select2_init')
