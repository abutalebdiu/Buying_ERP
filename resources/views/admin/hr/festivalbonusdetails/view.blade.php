@extends('admin.layouts.app', ['title' => 'Festival Bonus Sheet'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Festival Bonus Sheet')</h5></div></div>

            @if ($festival_bonus_id)
                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#payAllModal">
                    <i class="bi bi-cash-stack"></i> @lang('Pay Everyone Outstanding')
                </button>
            @endif

            <a href="{{ route('admin.festivalbonus.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-list-ul"></i> @lang('Occasions')
            </a>
        </div>

        <div class="card-body">
            <x-ajax-table :url="route('admin.festivalbonusdetail.index')" id="bonusSheetTable" exports
                          placeholder="Employee name or ID">
                <div class="col">
                    <select name="festival_bonus_id" class="form-select" aria-label="{{ __('Occasion') }}">
                        <option value="">@lang('All Occasions')</option>
                        @foreach ($festivalbonuses as $bonus)
                            <option value="{{ $bonus->id }}" @selected(request('festival_bonus_id') == $bonus->id)>
                                {{ $bonus->name }} ({{ $bonus->date }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col">
                    <select name="due" class="form-select" aria-label="{{ __('Show') }}">
                        <option value="">@lang('Everyone')</option>
                        <option value="yes" @selected(request('due') === 'yes')>@lang('Still owed')</option>
                    </select>
                </div>
            </x-ajax-table>
        </div>
    </div>

    @if ($festival_bonus_id)
        {{-- Paying the whole sheet from one account is what actually happens
             before a festival, so it is one action rather than N. --}}
        <div class="modal fade" id="payAllModal" tabindex="-1">
            <div class="modal-dialog">
                <form action="{{ route('admin.festivalbonuspayment.multiple') }}" method="POST">
                    @csrf
                    <input type="hidden" name="festival_bonus_id" value="{{ $festival_bonus_id }}">

                    <div class="modal-content">
                        <div class="modal-header">
                            <h6 class="modal-title">@lang('Pay Everyone Outstanding')</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>

                        <div class="modal-body">
                            <div class="row g-3">
                                <x-form-field label="Payment Date" name="date" width="col-12" required>
                                    <input type="date" class="form-control" name="date"
                                           value="{{ date('Y-m-d') }}" required>
                                </x-form-field>

                                <x-method-account-fields />
                            </div>

                            <div class="alert alert-info mt-3 mb-0">
                                <i class="bi bi-info-circle"></i>
                                @lang('Every employee with an outstanding balance on this occasion is paid in full. Anyone already settled is skipped.')
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">@lang('Cancel')</button>
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-check2"></i> @lang('Pay')
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <x-destroy-confirmation-modal />
    </div>
@endsection
