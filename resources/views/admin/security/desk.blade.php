@extends('admin.layouts.app', ['title' => 'Security Desk'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        use App\Support\Security;
        $me = (int) auth('admin')->id();
        $mfaOn = $users->where('mfa_on', true)->count();
        $owed = $users->filter(fn ($u) => $u->mfa_required && ! $u->mfa_on)->count();
        $cards = [
            ['Signed In Now', $sessions->count(), __(':n user(s), used in the last :m minutes', ['n' => $sessions->pluck('admin_id')->unique()->count(), 'm' => (int) config('session.lifetime', 120)]), 'bi-display', 'primary'],
            ['Two-step Sign-in', $mfaOn . ' / ' . $users->count(), __(Security::MFA_MODES[$settings['security.mfa']] ?? $settings['security.mfa']), 'bi-shield-lock', $settings['security.mfa'] === 'off' ? 'secondary' : 'success'],
            ['Still to Set Up', $owed, __('Users who must use two-step sign-in'), 'bi-person-exclamation', $owed ? 'warning' : 'success'],
            ['Failed Sign-ins, 7 Days', $failCount, __('Wrong passwords, lock-outs and wrong codes'), 'bi-exclamation-octagon', $failCount > 10 ? 'danger' : 'info'],
        ];
        $help = [
            'security.pw_min' => 'পাসওয়ার্ডে কমপক্ষে কতগুলো অক্ষর থাকতে হবে (৮ থেকে ৬৪)। অক্ষর ও সংখ্যা দুটোই লাগবে।',
            'security.pw_mixed' => 'চালু করলে পাসওয়ার্ডে বড় হাতের ও ছোট হাতের অক্ষর দুটোই লাগবে।',
            'security.pw_symbols' => 'চালু করলে পাসওয়ার্ডে # বা @ এর মতো একটি চিহ্ন লাগবে।',
            'security.pw_expiry_days' => 'এত দিন পর পাসওয়ার্ড বদলাতে হবে। ০ দিলে কখনো বদলাতে হবে না।',
            'security.pw_history' => 'শেষ এতগুলো পুরনো পাসওয়ার্ড আবার ব্যবহার করা যাবে না। ০ দিলে বন্ধ।',
            'security.idle_minutes' => 'এত মিনিট কিছু না করলে নিজে থেকে সাইন-আউট হবে। ০ দিলে সার্ভারের সেশন সময় (১২০ মিনিট) চলবে।',
            'attachments.max_mb' => 'রেকর্ডে (এলসি, শিপমেন্ট, স্টাইল ...) যোগ করা একটি ফাইল সর্বোচ্চ কত MB হতে পারবে। সার্ভারের PHP upload_max_filesize এর চেয়ে বড় দিলেও সার্ভারের সীমাই চলবে।',
            'security.mfa' => 'পাসওয়ার্ডের পর মোবাইলের Authenticator অ্যাপের ৬ অঙ্কের কোড লাগবে। শুরুতে বন্ধ, কারণ আপনি শুধু পাসওয়ার্ড দিয়ে লগইন চেয়েছিলেন।',
            'security.mfa_roles' => 'কোন রোলের জন্য দুই-ধাপের সাইন-ইন বাধ্যতামূলক। কোনোটি বাছাই না করলে সবার জন্য।',
        ];
        $chosenRoles = array_map('intval', array_filter(explode(',', (string) $settings['security.mfa_roles'])));
        $evColor = ['failed' => 'danger', 'locked out' => 'danger', 'code failed' => 'warning', 'recovery code used' => 'info'];
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.commercial.partials.cards')

        <div class="row g-3 mt-0">
            <div class="col-xl-8">
                {{-- ------------------------------------------------ users --}}
                <div class="card" id="security-users">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-people"></i></span>
                            <div><h5 class="erp-title">@lang('Users')</h5><div class="erp-sub">@lang('Password age, two-step sign-in and open sign-ins for each user.')</div></div>
                        </div>
                        <div class="d-flex gap-2">
                            @if (adminCan('admin.auditlog.logins'))<a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.auditlog.logins') }}"><i class="bi bi-clock-history"></i> @lang('Login History')</a>@endif
                            @if (adminCan('admin.auditlog.index'))<a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.auditlog.index') }}"><i class="bi bi-journal-text"></i> @lang('Audit Log')</a>@endif
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle small mb-0">
                                <thead class="table-light"><tr><th class="text-start">@lang('User')</th><th class="text-start">@lang('Role')</th><th class="text-start">@lang('Password Changed')</th><th class="text-start">@lang('Two-step')</th><th class="text-end">@lang('Signed In')</th><th class="text-start">@lang('Last Sign-in')</th><th class="text-end">@lang('Action')</th></tr></thead>
                                <tbody>
                                @foreach ($users as $u)
                                    <tr>
                                        <td class="text-start">{{ $u->name }} <div class="text-muted">{{ $u->username }}</div></td>
                                        <td class="text-start">{{ $u->role?->name ?? '—' }} @if ((int) $u->status !== 1 && $u->status !== 'Active')<span class="badge bg-secondary">@lang('Blocked')</span>@endif</td>
                                        <td class="text-start">{{ $u->password_changed_at ? \Carbon\Carbon::parse($u->password_changed_at)->format('d M Y') : '—' }}
                                            @if ($u->pw_expired)<span class="badge bg-warning text-dark">@lang('Must change')</span>@endif</td>
                                        <td class="text-start">
                                            @if ($u->mfa_on)<span class="badge bg-success">@lang('On')</span> <span class="text-muted">@lang(':n codes left', ['n' => $u->codes_left])</span>
                                            @elseif ($u->mfa_required)<span class="badge bg-warning text-dark">@lang('Required, not set up')</span>
                                            @else<span class="badge bg-light text-muted border">@lang('Off')</span>@endif
                                        </td>
                                        <td class="text-end">{{ $u->open_n }}</td>
                                        <td class="text-start">{{ $u->last_login_at ? \Carbon\Carbon::parse($u->last_login_at)->format('d M Y h:i A') : '—' }}</td>
                                        <td class="text-end text-nowrap">
                                            @if ((int) $u->id !== $me && ((int) $u->id !== 1 || $me === 1))
                                                @if ($u->open_n && adminCan('admin.security.signout'))
                                                    <form class="d-inline" method="POST" action="{{ route('admin.security.signout', $u->id) }}" onsubmit="return confirm('{{ __('Sign this user out everywhere?') }}')">@csrf
                                                        <button class="btn btn-outline-danger btn-sm" title="@lang('Sign out everywhere')"><i class="bi bi-box-arrow-right"></i></button></form>
                                                @endif
                                                @if ($u->mfa_on && adminCan('admin.security.mfareset'))
                                                    <form class="d-inline" method="POST" action="{{ route('admin.security.mfareset', $u->id) }}" onsubmit="return confirm('{{ __('Reset two-step sign-in for this user? They will set it up again.') }}')">@csrf
                                                        <button class="btn btn-outline-warning btn-sm" title="@lang('Reset two-step sign-in (lost phone)')"><i class="bi bi-phone-flip"></i></button></form>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- ------------------------------------------------ open sign-ins --}}
                <div class="card mt-3" id="security-sessions">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-display"></i></span>
                            <div><h5 class="erp-title">@lang('Signed In Now')</h5><div class="erp-sub">@lang('Ending a sign-in signs that browser out on its next click.')</div></div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($sessions->isEmpty())<div class="text-muted small">@lang('Nobody is signed in.')</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle small mb-0">
                                    <thead class="table-light"><tr><th class="text-start">@lang('User and Browser')</th><th class="text-start">@lang('IP Address')</th><th class="text-start">@lang('Signed In')</th><th class="text-start">@lang('Last Used')</th><th class="text-end">@lang('Action')</th></tr></thead>
                                    <tbody>
                                    @foreach ($sessions as $s)
                                        <tr>
                                            <td class="text-start">{{ $s->name }} @if ($s->session_key === $current)<span class="badge bg-primary">@lang('You, here')</span>@endif<div class="text-muted">{{ Security::browser($s->user_agent) }}</div></td>
                                            <td class="text-start">{{ $s->ip }}</td>
                                            <td class="text-start text-nowrap">{{ \Carbon\Carbon::parse($s->started_at)->format('d M, h:i A') }}</td>
                                            <td class="text-start">{{ \Carbon\Carbon::parse($s->last_seen_at)->diffForHumans() }}</td>
                                            <td class="text-end">
                                                @if ($s->session_key !== $current && adminCan('admin.security.endsession') && ((int) $s->admin_id !== 1 || $me === 1))
                                                    <form method="POST" action="{{ route('admin.security.endsession', $s->id) }}" onsubmit="return confirm('{{ __('End this sign-in?') }}')">@csrf
                                                        <button class="btn btn-outline-danger btn-sm" title="@lang('End this sign-in')" aria-label="@lang('End this sign-in')"><i class="bi bi-x-circle"></i></button></form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- ------------------------------------------------ failed sign-ins --}}
                <div class="card mt-3" id="security-failures">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-exclamation-octagon"></i></span>
                            <div><h5 class="erp-title">@lang('Failed Sign-ins, Last 7 Days')</h5><div class="erp-sub">@lang('After 5 wrong passwords in a row a user name is locked for a while.')</div></div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($failures->isEmpty())<div class="text-muted small">@lang('No failed sign-ins in the last 7 days.')</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle small mb-0">
                                    <thead class="table-light"><tr><th class="text-start">@lang('When')</th><th class="text-start">@lang('What')</th><th class="text-start">@lang('User Name Typed')</th><th class="text-start">@lang('Where')</th><th class="text-start">@lang('IP Address')</th></tr></thead>
                                    <tbody>
                                    @foreach ($failures as $f)
                                        <tr>
                                            <td class="text-start text-nowrap">{{ \Carbon\Carbon::parse($f->created_at)->format('d M Y h:i A') }}</td>
                                            <td class="text-start"><span class="badge bg-{{ $evColor[$f->event ?? ''] ?? 'secondary' }}">{{ __(ucfirst($f->event)) }}</span></td>
                                            <td class="text-start">{{ $f->username ?: '—' }}</td>
                                            <td class="text-start">{{ $f->guard === 'admin' ? __('Admin panel') : __('Employee portal') }}</td>
                                            <td class="text-start">{{ $f->ip }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ------------------------------------------------ settings --}}
            <div class="col-xl-4">
                <div class="card" id="security-settings">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-sliders"></i></span>
                            <div><h5 class="erp-title">@lang('Security Settings')</h5><div class="erp-sub">@lang('All start loose: password only, as chosen. Changes are kept in the audit log.')</div></div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if (adminCan('admin.security.settings'))
                            <form method="POST" action="{{ route('admin.security.settings') }}">
                                @csrf
                                @foreach (Security::SETTINGS as $key => [$label, $rules, $type])
                                    @php $f = str_replace('.', '_', $key); @endphp
                                    <div class="mb-3">
                                        <label class="form-label small mb-1" for="{{ $f }}">{{ __($label) }}</label>
                                        @if ($key === 'security.mfa')
                                            <select class="form-select form-select-sm @error($f) is-invalid @enderror" id="{{ $f }}" name="{{ $f }}">
                                                @foreach (Security::MFA_MODES as $k => $v)<option value="{{ $k }}" @selected(old($f, $settings[$key]) === $k)>{{ __($v) }}</option>@endforeach
                                            </select>
                                        @elseif ($key === 'security.mfa_roles')
                                            <select class="form-select form-select-sm @error($f) is-invalid @enderror @error($f.'.*') is-invalid @enderror" id="{{ $f }}" name="{{ $f }}[]" multiple size="{{ min(6, max(2, $roles->count())) }}">
                                                @foreach ($roles as $id => $name)<option value="{{ $id }}" @selected(in_array((int) $id, array_map('intval', (array) old($f, $chosenRoles)), true))>{{ $name }}</option>@endforeach
                                            </select>
                                            <div class="form-text">@lang('None chosen means every role. Used only when two-step sign-in is required.')</div>
                                        @elseif ($type === 'boolean')
                                            <select class="form-select form-select-sm @error($f) is-invalid @enderror" id="{{ $f }}" name="{{ $f }}">
                                                <option value="0" @selected(old($f, $settings[$key]) === '0')>@lang('No')</option>
                                                <option value="1" @selected(old($f, $settings[$key]) === '1')>@lang('Yes')</option>
                                            </select>
                                        @else
                                            @php
                                                $mn = collect($rules)->first(fn ($r) => str_starts_with($r, 'min:'));
                                                $mx = collect($rules)->first(fn ($r) => str_starts_with($r, 'max:'));
                                            @endphp
                                            <input type="number" step="1" min="{{ substr($mn, 4) }}" max="{{ substr($mx, 4) }}" class="form-control form-control-sm @error($f) is-invalid @enderror" id="{{ $f }}" name="{{ $f }}" value="{{ old($f, $settings[$key]) }}" required>
                                        @endif
                                        @error($f)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                        @error($f.'.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                        <div class="form-text">{{ $help[$key] ?? '' }}</div>
                                    </div>
                                @endforeach
                                <button class="btn btn-primary btn-sm"><i class="bi bi-check2"></i> @lang('Save Settings')</button>
                            </form>
                        @else
                            <ul class="small mb-0 ps-3">
                                @foreach (Security::SETTINGS as $key => [$label])<li>{{ __($label) }}: <strong>{{ $settings[$key] === '' ? '—' : $settings[$key] }}</strong></li>@endforeach
                            </ul>
                        @endif
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-body small">
                        <div class="fw-semibold mb-1"><i class="bi bi-info-circle"></i> @lang('Two-step sign-in')</div>
                        <p class="mb-1">@lang('Each user turns it on in My Security with an authenticator app (Google Authenticator, Microsoft Authenticator or similar) by typing in the key shown. Eight recovery codes cover a lost phone; a manager can also reset it here.')</p>
                        @if (adminCan('admin.backup.index'))<a href="{{ route('admin.backup.index') }}">@lang('Backups')</a> · @endif
                        @if (adminCan('admin.systemhealth.index'))<a href="{{ route('admin.systemhealth.index') }}">@lang('System Health')</a> · @endif
                        @if (adminCan('admin.integrationlog.index'))<a href="{{ route('admin.integrationlog.index') }}">@lang('Integration Log')</a>@endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
