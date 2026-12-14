@extends('admin.layouts.app', ['title' => 'All Staff'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">All Staff</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary  cuModalBtn"
                    data-modal_title="@lang('Add New Staff')">
                    <i class="las la-plus"></i>@lang('Add New')
                </button>
                </div>
        </div>
        <div class="card-body">
            <x-ajax-table :url="route('admin.staff.index')" id="staffTable"
                          placeholder="Username, name, email or mobile">
            </x-ajax-table>
        </div>
    </div>

    <x-confirmation-modal />

    <!-- Create Update Modal -->
    <div class="modal fade" id="cuModal">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form action="{{ route('admin.staff.save') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group mb-3">
                            <label class="form-lebel" for="name">@lang('Name')</label>
                            <input id="name" type="text" class="form-control" name="name" required>
                        </div>

                        <div class="form-group mb-3">
                            <label class="form-lebel" for="username">@lang('Username')</label>
                            <input id="username" type="text" class="form-control" name="username" required>
                        </div>

                        <div class="form-group mb-3">
                            <label class="form-lebel" for="email">@lang('Email')</label>
                            <input id="email" type="email" class="form-control" name="email" required>
                        </div>
                        <div class="form-group mb-3">
                            <label class="form-lebel" for="mobile">@lang('Mobile')</label>
                            <input id="mobile" type="text" class="form-control" name="mobile" required>
                        </div>

                        <div class="form-group mb-3">
                            <label class="form-lebel" for="role_id">@lang('Role')</label>
                            <select id="role_id" name="role_id" class="form-select" required>
                                <option value="" disabled selected>@lang('Select One')</option>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label class="form-lebel" for="password">@lang('Password')</label>
                            <div class="input-group">
                                <input id="password" class="form-control" name="password" type="text" required>
                                <button class="input-group-text generatePassword" type="button">@lang('Generate')</button>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary w-100 h-45">@lang('Submit')</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </div>
@endsection



@push('script')
    <script>
        (function($) {
            "use strict";
            $('.generatePassword').on('click', function() {
                $(this).siblings('[name=password]').val(generatePassword());
            });

            $('.cuModalBtn').on('click', function() {
                let passwordField = $('#cuModal').find($('[name=password]'));
                let label = passwordField.parents('.form-group mb-3').find('label')
                if ($(this).data('resource')) {
                    passwordField.removeAttr('required');
                    label.removeClass('required')
                } else {
                    passwordField.attr('required', 'required');
                    label.addClass('required')
                }
            });

            function generatePassword(length = 12) {
                let charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+<>?/";
                let password = '';

                for (var i = 0, n = charset.length; i < length; ++i) {
                    password += charset.charAt(Math.floor(Math.random() * n));
                }

                return password
            }
        })(jQuery);
    </script>
@endpush
