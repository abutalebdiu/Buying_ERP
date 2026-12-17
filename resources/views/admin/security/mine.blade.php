@extends('admin.layouts.app', ['title' => 'My Security'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        use App\Support\Security;
        $evColor = ['login' => 'success', 'logout' => 'secondary', 'failed' => 'danger', 'locked out' => 'danger', 'code failed' => 'warning', 'recovery code used' => 'info'];
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="row g-3">
            <div class="col-xl-6">
                {{-- ------------------------------------------------ password --}}
                <div class="card" id="my-password">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-key"></i></span>
                            <div><h5 class="erp-title">@lang('Password')</h5><div class="erp-sub">{{ Security::passwordHint() }}</div></div>
                        </div>
                        <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.password') }}"><i class="bi bi-pencil"></i> @lang('Change Password')</a>
                    </div>
                    <div class="card-body small">
                        <div>@lang('Last changed'): <strong>{{ $changed ? \Carbon\Carbon::parse($changed)->format('d M Y') : '—' }}</strong></div>
                        @if ($expiresOn)
                            <div class="{{ $expiresOn->isPast() ? 'text-danger' : '' }}">@lang('Must be changed by'): <strong>{{ $expiresOn->format('d M Y') }}</strong></div>
                        @else
                            <div class="text-muted">@lang('Your password does not have to be changed on a schedule.')</div>
                        @endif
                    </div>
                </div>

                {{-- ------------------------------------------------ two-step sign-in --}}
                <div class="card mt-3" id="my-twostep">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-shield-lock"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('Two-step Sign-in')
                                    @if ($enabled)<span class="badge bg-success">@lang('On')</span>@elseif ($required)<span class="badge bg-warning text-dark">@lang('Required')</span>@else<span class="badge bg-light text-muted border">@lang('Off')</span>@endif
                                </h5>
                                <div class="erp-sub">@lang('After your password, a 6-digit code from an app on your phone.')</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($codes)
                            <div class="alert alert-warning" id="recoveryCodes">
                                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle"></i> @lang('Your recovery codes. They are shown only now.')</div>
                                <div class="small mb-2">@lang('Write them down or print them and keep them safe. Each works once, in place of a code, if you lose your phone.')</div>
                                <div class="row g-1 font-monospace">@foreach ($codes as $c)<div class="col-6 col-md-3"><code class="fs-6">{{ $c }}</code></div>@endforeach</div>
                                <button type="button" class="btn btn-outline-dark btn-sm mt-2" onclick="window.print()"><i class="bi bi-printer"></i> @lang('Print')</button>
                            </div>
                        @endif

                        @if ($mode === 'off' && ! $enabled)
                            <div class="text-muted small">@lang('Two-step sign-in is turned off for this system. You sign in with your password only.')</div>
                        @elseif ($enabled)
                            <p class="small mb-2">@lang('On since :d. Recovery codes left: :n.', ['d' => \Carbon\Carbon::parse($row->enabled_at)->format('d M Y'), 'n' => $codesLeft])</p>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <form method="POST" action="{{ route('admin.mysecurity.mfacodes') }}">
                                        @csrf
                                        <label class="form-label small mb-1" for="codes_code">@lang('New recovery codes')</label>
                                        <div class="input-group input-group-sm">
                                            <input type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="7" class="form-control @error('code') is-invalid @enderror" id="codes_code" name="code" placeholder="@lang('Code from the app')" required>
                                            <button class="btn btn-outline-primary">@lang('Make')</button>
                                        </div>
                                        @error('code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    </form>
                                </div>
                                <div class="col-md-6">
                                    @if ($required)
                                        <div class="small text-muted">@lang('Required for your role, so it cannot be turned off. If you lose your phone, use a recovery code or ask a manager to reset it.')</div>
                                    @else
                                        <form method="POST" action="{{ route('admin.mysecurity.mfaoff') }}" onsubmit="return confirm('{{ __('Turn off two-step sign-in?') }}')">
                                            @csrf
                                            <label class="form-label small mb-1" for="off_password">@lang('Turn off')</label>
                                            <div class="input-group input-group-sm">
                                                <input type="password" autocomplete="current-password" maxlength="100" class="form-control @error('password') is-invalid @enderror" id="off_password" name="password" placeholder="@lang('Your password')" required>
                                                <button class="btn btn-outline-danger">@lang('Turn Off')</button>
                                            </div>
                                            @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @elseif ($pending)
                            <ol class="small ps-3 mb-3">
                                <li>@lang('Open an authenticator app on your phone (Google Authenticator, Microsoft Authenticator or similar) and choose to add an account by typing a key.')</li>
                                <li>@lang('Type this key, time based:')
                                    <div class="my-2 p-2 bg-light border rounded font-monospace fs-6 text-break" id="setupKey">{{ Security::groupKey($pending) }}</div>
                                    <div class="text-muted">@lang('Account name: :n', ['n' => $admin->username ?: $admin->email])</div>
                                </li>
                                <li>@lang('Type the 6-digit code the app shows:')</li>
                            </ol>
                            <form method="POST" action="{{ route('admin.mysecurity.mfaconfirm') }}" class="d-flex flex-wrap gap-2 align-items-start">
                                @csrf
                                <div>
                                    <input type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="7" pattern="\d{3}\s?\d{3}" class="form-control @error('code') is-invalid @enderror" style="max-width:10rem" id="code" name="code" placeholder="123456" required autofocus>
                                    @error('code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                                <button class="btn btn-primary"><i class="bi bi-check2"></i> @lang('Turn On')</button>
                            </form>
                            <details class="small mt-3"><summary class="text-muted">@lang('Link for apps that take one')</summary><code class="text-break">{{ Security::otpauthUri($admin, $pending) }}</code></details>
                        @else
                            @if ($required)<div class="alert alert-warning small"><i class="bi bi-exclamation-triangle"></i> @lang('Two-step sign-in is required for your role. Set it up to go on using the system.')</div>@endif
                            <p class="small">@lang('You will need your phone with an authenticator app. It takes about a minute.')</p>
                            <form method="POST" action="{{ route('admin.mysecurity.mfastart') }}">@csrf
                                <button class="btn btn-primary btn-sm"><i class="bi bi-shield-plus"></i> @lang('Set Up Two-step Sign-in')</button></form>
                        @endif
                        <div class="form-text mt-3">পাসওয়ার্ডের পর মোবাইলের Authenticator অ্যাপের ৬ অঙ্কের কোড লাগবে। ফোন হারালে রিকভারি কোড ব্যবহার করুন, অথবা ম্যানেজারকে Security Desk থেকে রিসেট করতে বলুন।</div>
                    </div>
                </div>
            </div>

            <div class="col-xl-6">
                {{-- ------------------------------------------------ my sign-ins --}}
                <div class="card" id="my-sessions">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-display"></i></span>
                            <div><h5 class="erp-title">@lang('Where You Are Signed In')</h5><div class="erp-sub">@lang('Open now, and ended in the last 7 days.')</div></div>
                        </div>
                        @if (count($openIds) > 1)
                            <form method="POST" action="{{ route('admin.mysecurity.endothers') }}" onsubmit="return confirm('{{ __('Sign out everywhere else?') }}')">@csrf
                                <button class="btn btn-outline-danger btn-sm"><i class="bi bi-box-arrow-right"></i> @lang('Sign Out Everywhere Else')</button></form>
                        @endif
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle small mb-0">
                                <thead class="table-light"><tr><th class="text-start">@lang('Browser')</th><th class="text-start">@lang('IP Address')</th><th class="text-start">@lang('Last Used')</th><th class="text-start">@lang('State')</th><th></th></tr></thead>
                                <tbody>
                                @forelse ($sessions as $s)
                                    @php $here = $s->session_key === $current; $isOpen = in_array($s->id, $openIds); @endphp
                                    <tr>
                                        <td class="text-start">{{ Security::browser($s->user_agent) }} @if ($here)<span class="badge bg-primary">@lang('This browser')</span>@endif</td>
                                        <td class="text-start">{{ $s->ip }}</td>
                                        <td class="text-start">{{ \Carbon\Carbon::parse($s->last_seen_at)->format('d M Y h:i A') }}</td>
                                        <td class="text-start">
                                            @if ($s->ended_at)<span class="text-muted">{{ __(Security::END_REASONS[$s->end_reason ?? ''] ?? 'Ended') }}</span>
                                            @elseif ($isOpen)<span class="badge bg-success">@lang('Open')</span>
                                            @else<span class="text-muted">@lang('Timed out')</span>@endif
                                        </td>
                                        <td class="text-end">
                                            @if (! $here && ! $s->ended_at)
                                                <form method="POST" action="{{ route('admin.mysecurity.endsession', $s->id) }}">@csrf<button class="btn btn-outline-danger btn-sm" title="@lang('End')"><i class="bi bi-x-circle"></i></button></form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-muted">@lang('None.')</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- ------------------------------------------------ my recent sign-ins --}}
                <div class="card mt-3" id="my-logins">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-clock-history"></i></span>
                            <div><h5 class="erp-title">@lang('Your Recent Sign-ins')</h5><div class="erp-sub">@lang('If you see one that was not you, change your password and sign out everywhere else.')</div></div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle small mb-0">
                                <thead class="table-light"><tr><th class="text-start">@lang('When')</th><th class="text-start">@lang('What')</th><th class="text-start">@lang('Browser')</th><th class="text-start">@lang('IP Address')</th></tr></thead>
                                <tbody>
                                @forelse ($logins as $l)
                                    <tr>
                                        <td class="text-start text-nowrap">{{ \Carbon\Carbon::parse($l->created_at)->format('d M Y h:i A') }}</td>
                                        <td class="text-start"><span class="badge bg-{{ $evColor[$l->event ?? ''] ?? 'secondary' }}">{{ __(ucfirst($l->event)) }}</span></td>
                                        <td class="text-start">{{ Security::browser($l->user_agent) }}</td>
                                        <td class="text-start">{{ $l->ip }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-muted">@lang('None.')</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
