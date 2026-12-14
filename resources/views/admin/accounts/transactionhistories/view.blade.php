@extends('admin.layouts.app', ['title' => 'Transaction History List'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">Transaction History List</h5></div></div>
        </div>
        <div class="card-body">

            {{-- Search box, date range, page size and the export buttons come
                 from the component. Module and Credit/Debit are specific to the
                 ledger, so only they go in the slot. Module is a multi-select:
                 the controller takes module_id[] and whereIn's it, so several
                 related modules can be read together. --}}
            <x-ajax-table :url="route('admin.transactionhistory.index')" id="transactionHistoryTable" exports date-range
                          placeholder="Tnx no, invoice no or note">
                <div class="col">
                    <select class="form-select select2-module" name="module_id[]" aria-label="{{ __('Module') }}" multiple
                            data-placeholder="{{ __('All Modules') }}">
                        @foreach ($modules as $module)
                            <option value="{{ $module->id }}"
                                @selected(in_array((string) $module->id, (array) request('module_id', []), true))>
                                {{ __($module->name) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col">
                    <select class="form-select" name="cdf_type" aria-label="{{ __('Credit or debit') }}">
                        <option value="">@lang('Credit / Debit')</option>
                        <option value="credit" @selected(request('cdf_type') === 'credit')>@lang('Credit')</option>
                        <option value="debit" @selected(request('cdf_type') === 'debit')>@lang('Debit')</option>
                    </select>
                </div>
            </x-ajax-table>
        </div>
    </div>
    </div>
@endsection

@include('components.select2')

@push('style')
    <style>
        /* select2's multi-select is not styled by the admin theme — line it up
           with the Bootstrap controls beside it in the same filter row. */
        .select2-container { width: 100% !important; }
        .select2-container--default .select2-selection--multiple {
            border: 1px solid #dee2e6;
            border-radius: .375rem;
            min-height: 38px;
            padding: 1px 4px;
        }
    </style>
@endpush

@push('script')
    <script>
        $(document).ready(function() {
            $('.select2-module').select2({
                width: '100%',
                placeholder: $('.select2-module').data('placeholder'),
                closeOnSelect: false
            });
        });
    </script>
@endpush
