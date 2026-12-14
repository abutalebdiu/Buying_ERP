@extends('admin.layouts.app',['title'=> 'System Configuration'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <form action="" method="post">
                @csrf
                <div class="card-body">
                    <ul class="list-group">
                        <li class="flex-wrap gap-2 list-group-item d-flex flex-sm-nowrap justify-content-between align-items-center">
                            <div>
                                <p class="mb-0 fw-bold">@lang('User Registration')</p>
                                <p class="mb-0">
                                    <small>@lang('If you disable this module, no one can register on this system')</small>
                                </p>
                            </div>
                            <div class="form-group">
                                <input type="checkbox" data-width="100%" data-onstyle="success" data-offstyle="danger" data-bs-toggle="toggle" data-height="35" data-on="@lang('Enable')" data-off="@lang('Disable')" name="registration" @if(gs('registration')) checked @endif>
                            </div>
                        </li>
                        <li class="flex-wrap gap-2 list-group-item d-flex flex-sm-nowrap justify-content-between align-items-center">
                            <div>
                                <p class="mb-0 fw-bold">@lang('Force SSL')</p>
                                <p class="mb-0">
                                    <small>@lang('By enabling') <span class="fw-bold">@lang("Force SSL (Secure Sockets Layer)")</span> @lang('the system will force a visitor that he/she must have to visit in secure mode. Otherwise, the site will be loaded in secure mode.')</small>
                                </p>
                            </div>
                            <div class="form-group">
                                <input type="checkbox" data-width="100%" data-onstyle="success" data-offstyle="danger" data-bs-toggle="toggle" data-height="35" data-on="@lang('Enable')" data-off="@lang('Disable')" name="force_ssl" @if(gs('force_ssl')) checked @endif>
                            </div>
                        </li>
                        <li class="flex-wrap gap-2 list-group-item d-flex flex-sm-nowrap justify-content-between align-items-center">
                            <div>
                                <p class="mb-0 fw-bold">@lang('Agree Policy')</p>
                                <p class="mb-0">
                                    <small>@lang('If you enable this module, that means a user must have to agree with your system\'s') <a href="{{ route('admin.frontend.sections','policy_pages') }}">@lang('policies')</a> @lang('during registration.')</small>
                                </p>
                            </div>
                            <div class="form-group">
                                <input type="checkbox" data-width="100%" data-onstyle="success" data-offstyle="danger" data-bs-toggle="toggle" data-height="35" data-on="@lang('Enable')" data-off="@lang('Disable')" name="agree" @if(gs('agree')) checked @endif>
                            </div>
                        </li>

                        <li class="flex-wrap gap-2 list-group-item d-flex flex-sm-nowrap justify-content-between align-items-center">
                            <div>
                                <p class="mb-0 fw-bold">@lang('Force Secure Password')</p>
                                <p class="mb-0">
                                    <small>@lang('By enabling this module, a user must set a secure password while signing up or changing the password.')</small>
                                </p>
                            </div>
                            <div class="form-group">
                                <input type="checkbox" data-width="100%" data-onstyle="success" data-offstyle="danger" data-bs-toggle="toggle" data-height="35" data-on="@lang('Enable')" data-off="@lang('Disable')" name="secure_password" @if(gs('secure_password')) checked @endif>
                            </div>
                        </li>

                        <li class="flex-wrap gap-2 list-group-item d-flex flex-sm-nowrap justify-content-between align-items-center">
                            <div>
                                <p class="mb-0 fw-bold">@lang('Email Verification')</p>
                                <p class="mb-0">
                                    <small>
                                        @lang('If you enable') <span class="fw-bold">@lang('Email Verification')</span>, @lang('users have to verify their email to access the dashboard. A 6-digit verification code will be sent to their email to be verified.')
                                        <br>
                                        <span class="fw-bold"><i>@lang('Note'):</i></span> <i>@lang('Make sure that the') <span class="fw-bold">@lang('Email Notification') </span> @lang('module is enabled')</i>
                                    </small>
                                </p>
                            </div>
                            <div class="form-group">
                                <input type="checkbox" data-width="100%" data-onstyle="success" data-offstyle="danger" data-bs-toggle="toggle" data-height="35" data-on="@lang('Enable')" data-off="@lang('Disable')" name="ev" @if(gs('ev')) checked @endif>
                            </div>
                        </li>

                        <li class="flex-wrap gap-2 list-group-item d-flex flex-sm-nowrap justify-content-between align-items-center">
                            <div>
                                <p class="mb-0 fw-bold">@lang('Email Notification')</p>
                                <p class="mb-0">
                                    <small>@lang('If you enable this module, the system will send emails to users where needed. Otherwise, no email will be sent.If you enable this module, the system will send emails to users where needed. Otherwise, no email will be sent.') <code>@lang('So be sure before disabling this module that, the system doesn\'t need to send any emails.')</code></small>
                                </p>
                            </div>
                            <div class="form-group">
                                <input type="checkbox" data-width="100%" data-onstyle="success" data-offstyle="danger" data-bs-toggle="toggle" data-height="35" data-on="@lang('Enable')" data-off="@lang('Disable')" name="en" @if(gs('en')) checked @endif>
                            </div>
                        </li>

                        <li class="flex-wrap gap-2 list-group-item d-flex flex-sm-nowrap justify-content-between align-items-center">
                            <div>
                                <p class="mb-0 fw-bold">@lang('Mobile Verification')</p>
                                <p class="mb-0">
                                    <small>
                                        @lang('If you enable') <span class="fw-bold">@lang('Mobile Verification')</span>, @lang('users have to verify their mobile to access the dashboard. A 6-digit verification code will be sent to their mobile to be verified.')
                                        <br>
                                        <span class="fw-bold"><i>@lang('Note'):</i></span> <i>@lang('Make sure that the') <span class="fw-bold">@lang('SMS Notification') </span> @lang('module is enabled')</i>
                                    </small>
                                </p>
                            </div>
                            <div class="form-group">
                                <input type="checkbox" data-width="100%" data-onstyle="success" data-offstyle="danger" data-bs-toggle="toggle" data-height="35" data-on="@lang('Enable')" data-off="@lang('Disable')" name="sv" @if(gs('sv')) checked @endif>
                            </div>
                        </li>


                        <li class="flex-wrap gap-2 list-group-item d-flex flex-sm-nowrap justify-content-between align-items-center">
                            <div>
                                <p class="mb-0 fw-bold">@lang('SMS Notification')</p>
                                <p class="mb-0">
                                    <small>@lang('If you enable this module, the system will send SMS to users where needed. Otherwise, no SMS will be sent.') <code>@lang('So be sure before disabling this module that, the system doesn\'t need to send any SMS.')</code></small>
                                </p>
                            </div>
                            <div class="form-group">
                                <input type="checkbox" data-width="100%" data-onstyle="success" data-offstyle="danger" data-bs-toggle="toggle" data-height="35" data-on="@lang('Enable')" data-off="@lang('Disable')" name="sn" @if(gs('sn')) checked @endif>
                            </div>
                        </li>

                        <li class="flex-wrap gap-2 list-group-item d-flex flex-sm-nowrap justify-content-between align-items-center">
                            <div>
                                <p class="mb-0 fw-bold">@lang('Language Option')</p>
                                <p class="mb-0">
                                    <small>@lang('If you enable this module, users can change the language according to their needs')</small>
                                </p>
                            </div>
                            <div class="form-group">
                                <input type="checkbox" data-width="100%" data-onstyle="success" data-offstyle="danger" data-bs-toggle="toggle" data-height="35" data-on="@lang('Enable')" data-off="@lang('Disable')" name="multi_language" @if(gs('multi_language')) checked @endif>
                            </div>
                        </li>

                        <li class="flex-wrap gap-2 list-group-item d-flex flex-sm-nowrap justify-content-between align-items-center">
                            <div>
                                <p class="mb-0 fw-bold"><label for="stock_valuation_basis">@lang('Stock valuation for damage and adjustments')</label></p>
                                <p class="mb-0">
                                    <small>@lang('The rate per unit offered for damaged stock and stock adjustments when the rate field is left blank. FIFO uses what the oldest stock on hand cost; Purchase price uses the product\'s current purchase price. Whatever rate is used is saved on the entry and never changes afterwards. Inventory in the books always moves by the FIFO cost; the difference goes to Stock Valuation Variance.')</small>
                                </p>
                            </div>
                            <div class="form-group" style="width: 200px">
                                <select name="stock_valuation_basis" id="stock_valuation_basis" class="form-select">
                                    <option value="fifo" @selected(gs('stock_valuation_basis') !== 'purchase_price')>@lang('FIFO cost')</option>
                                    <option value="purchase_price" @selected(gs('stock_valuation_basis') === 'purchase_price')>@lang('Purchase price')</option>
                                </select>
                            </div>
                        </li>

                    </ul>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary w-100">@lang('Submit')</button>
                </div>
            </form>
        </div>
    </div>
</div>
    </div>
@endsection

@push('style')
    <style>
        .toggle.btn-lg{
            height: 37px !important;
            min-height: 37px !important;
        }
        .toggle-handle{
            width: 25px !important;
            padding: 0;
        }
        .form-group{
            width: 125px;
            margin-bottom: 0;
            flex-shrink: 0
        }
        .list-group-item:hover {
            background-color: #F7F7F7
        }
    </style>
@endpush
