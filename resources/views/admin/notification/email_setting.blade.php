@extends('admin.layouts.app',['title'=> 'Email Notification Settings'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@php
    $config = $general->mail_config;
    $method = old('email_method', @$config->name === 'smtp' ? 'smtp' : 'php');
    $fromDomain = substr(strrchr((string) $general->email_from, '@') ?: '', 1);
@endphp
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card">
                <form action="{{ route('admin.setting.notification.email.update') }}" method="POST" autocomplete="off">
                    @csrf
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3 form-group">
                                    <label class="form-label" for="email_method">@lang('Email Send Method')</label>
                                    <select id="email_method" name="email_method" class="form-control">
                                        <option value="smtp" @selected($method == 'smtp')>@lang('SMTP (Webmail)')</option>
                                        <option value="php" @selected($method == 'php')>@lang('PHP Mail')</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3 form-group">
                                    <label class="form-label" for="email_from">@lang('From Email')</label>
                                    <input id="email_from" type="email" class="form-control" name="email_from" maxlength="40" required
                                        value="{{ old('email_from', $general->email_from) }}" placeholder="no-reply@yourdomain.com">
                                    <small class="text-muted">@lang('Shown as the sender. Webmail servers usually require the same address as the username.')</small>
                                </div>
                            </div>
                        </div>

                        <div class="row" data-smtp @if ($method != 'smtp') hidden @endif>
                            <div class="col-md-6">
                                <div class="mb-3 form-group">
                                    <label class="form-label" for="host">@lang('SMTP Host')</label>
                                    <input id="host" type="text" class="form-control" name="host" placeholder="mail.yourdomain.com"
                                        value="{{ old('host', @$config->host) }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3 form-group">
                                    <label class="form-label" for="enc">@lang('Encryption')</label>
                                    <select id="enc" class="form-control" name="enc">
                                        <option value="ssl" data-port="465" @selected(old('enc', @$config->enc) == 'ssl')>SSL</option>
                                        <option value="tls" data-port="587" @selected(old('enc', @$config->enc) == 'tls')>TLS</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3 form-group">
                                    <label class="form-label" for="port">@lang('Port')</label>
                                    <input id="port" type="number" class="form-control" name="port" placeholder="465"
                                        value="{{ old('port', @$config->port) }}">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3 form-group">
                                    <label class="form-label" for="username">@lang('Username')</label>
                                    <input id="username" type="text" class="form-control" name="username" placeholder="no-reply@yourdomain.com"
                                        value="{{ old('username', @$config->username) }}" autocomplete="off">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3 form-group">
                                    <label class="form-label" for="password">@lang('Password')</label>
                                    <div class="input-group">
                                        <input id="password" type="password" class="form-control" name="password" autocomplete="new-password"
                                            placeholder="{{ @$config->password ? __('Saved. Leave empty to keep it') : __('Mailbox password') }}">
                                        <button type="button" class="btn btn-outline-secondary" data-show-password aria-label="@lang('Show password')">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary w-100 h-45">@lang('Save Settings')</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="mb-2">@lang('Send a test email')</h6>
                    <p class="text-muted small">@lang('Save the settings first, then check that a message arrives.')</p>
                    <form action="{{ route('admin.setting.notification.email.test') }}" method="POST">
                        @csrf
                        <input type="email" name="email" class="form-control mb-2" required placeholder="@lang('Email Address')"
                            value="{{ auth('admin')->user()->email }}">
                        <button type="submit" class="btn btn-outline-primary w-100"><i class="las la-paper-plane"></i> @lang('Send Test Mail')</button>
                    </form>
                </div>
            </div>
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-envelope"></i></span><div><h5 class="erp-title">@lang('Email Notification Settings')</h5></div></div>
                </div>
                <div class="card-body small">
                    <h6 class="mb-2">@lang('Webmail settings')</h6>
                    <ul class="ps-3 mb-2">
                        <li>@lang('Host'): <code>mail.{{ $fromDomain ?: 'yourdomain.com' }}</code></li>
                        <li>SSL: <code>465</code> &nbsp; TLS: <code>587</code></li>
                        <li>@lang('Username is the full email address.')</li>
                    </ul>
                    @if ($fromDomain)
                        <a href="https://webmail.{{ $fromDomain }}" target="_blank" rel="noopener">@lang('Open webmail') <i class="bi bi-box-arrow-up-right"></i></a>
                    @endif
                    <p class="text-muted mb-0 mt-2">@lang('Password reset codes are sent with these settings.')</p>
                </div>
            </div>
        </div>
    </div>
    </div>
@endsection
@push('script')
    <script>
        (function ($) {
            "use strict";
            $('select[name=email_method]').on('change', function () {
                $('[data-smtp]').prop('hidden', this.value !== 'smtp');
            });
            $('select[name=enc]').on('change', function () {
                $('input[name=port]').val($(this).find(':selected').data('port'));
            });
            $('[data-show-password]').on('click', function () {
                var input = $('input[name=password]');
                var show = input.attr('type') === 'password';
                input.attr('type', show ? 'text' : 'password');
                $(this).find('i').attr('class', show ? 'bi bi-eye-slash' : 'bi bi-eye');
            });
        })(jQuery);
    </script>
@endpush
