@extends('admin.layouts.app', ['title' => 'Backups'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        use App\Support\Backup;
        $lastAge = $last ? $last->started_at->diffForHumans() : null;
        $old = ! $last || $last->started_at->lt(now()->subDays(2));
        $cards = [
            ['Last Good Backup', $last ? $last->started_at->format('d M Y h:i A') : __('None yet'), $last ? $lastAge . ' · ' . number_format((float) $last->size_mb, 3) . ' MB' : __('Make one now'), 'bi-shield-check', $old ? 'danger' : 'success'],
            ['Nightly Backup', $settings['backup.auto'] === '1' ? __('On at :t', ['t' => $settings['backup.time']]) : __('Off'), __('Needs the cron line on the server'), 'bi-moon-stars', $settings['backup.auto'] === '1' ? 'info' : 'warning'],
            ['Files on the Server', $onServer, __('Keeps the newest :n', ['n' => $settings['backup.keep']]), 'bi-hdd-stack', 'primary'],
            ['Failed in 7 Days', $failed, $free !== false && $free !== null ? __(':g GB free on the disk', ['g' => number_format($free / 1073741824, 1)]) : '', 'bi-exclamation-octagon', $failed ? 'danger' : 'success'],
        ];
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.commercial.partials.cards')
        <div class="row g-3 mt-0">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-database-check"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('Backups')</h5>
                                <div class="erp-sub">{{ $total }} @lang('records in total'). @lang('Each file is read back to its end to check it is whole.')</div>
                            </div>
                        </div>
                        @if (adminCan('admin.backup.run'))
                            <form method="POST" action="{{ route('admin.backup.run') }}" onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').innerHTML = '{{ __('Working...') }}'">
                                @csrf
                                <button class="btn btn-primary btn-sm"><i class="bi bi-play-circle"></i> @lang('Make a Backup Now')</button>
                            </form>
                        @endif
                    </div>
                    <div class="card-body">
                        <x-ajax-table :url="route('admin.backup.index')" id="backuplogTable" exports placeholder="Search"></x-ajax-table>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card" id="backup-settings">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-sliders"></i></span>
                            <div><h5 class="erp-title">@lang('Backup Settings')</h5><div class="erp-sub">@lang('Changes are kept in the audit log.')</div></div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if (adminCan('admin.backup.settings'))
                            <form method="POST" action="{{ route('admin.backup.settings') }}">
                                @csrf
                                <div class="mb-2">
                                    <label class="form-label small mb-1" for="backup_auto">@lang('Make a backup every night')</label>
                                    <select class="form-select form-select-sm @error('backup_auto') is-invalid @enderror" id="backup_auto" name="backup_auto">
                                        <option value="1" @selected(old('backup_auto', $settings['backup.auto']) === '1')>@lang('Yes')</option>
                                        <option value="0" @selected(old('backup_auto', $settings['backup.auto']) === '0')>@lang('No')</option>
                                    </select>
                                    @error('backup_auto')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small mb-1" for="backup_time">@lang('Time of the nightly backup (24-hour)')</label>
                                    <input type="time" class="form-control form-control-sm @error('backup_time') is-invalid @enderror" id="backup_time" name="backup_time" value="{{ old('backup_time', $settings['backup.time']) }}" required>
                                    @error('backup_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small mb-1" for="backup_keep">@lang('Backups to keep on the server')</label>
                                    <input type="number" min="1" max="90" step="1" class="form-control form-control-sm @error('backup_keep') is-invalid @enderror" id="backup_keep" name="backup_keep" value="{{ old('backup_keep', $settings['backup.keep']) }}" required>
                                    @error('backup_keep')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="form-text">প্রতি রাতে নির্দিষ্ট সময়ে পুরো ডাটাবেসের ব্যাকআপ হবে; সবচেয়ে নতুন যতগুলো রাখতে বলবেন ততগুলো থাকবে, পুরনোগুলো মুছে যাবে।</div>
                                <button class="btn btn-primary btn-sm mt-2"><i class="bi bi-check2"></i> @lang('Save Settings')</button>
                            </form>
                        @else
                            <ul class="small mb-0 ps-3">
                                @foreach (Backup::SETTINGS as $key => [$label])<li>{{ __($label) }}: <strong>{{ $settings[$key] }}</strong></li>@endforeach
                            </ul>
                        @endif
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-info-circle"></i></span>
                            <div><h5 class="erp-title">@lang('Keep a Copy Elsewhere')</h5><div class="erp-sub">@lang('A backup on the same server is lost with the server.')</div></div>
                        </div>
                    </div>
                    <div class="card-body small">
                        <p class="mb-2">@lang('Download a backup now and then and keep it on another computer or a drive. The nightly backup runs only when this line is added once in cPanel > Cron Jobs (every minute):')</p>
                        <pre class="bg-light border rounded p-2 small mb-2" style="white-space:pre-wrap">* * * * * cd {{ base_path() }} && php artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1</pre>
                        <p class="mb-0">ব্যাকআপ একই সার্ভারে থাকলে সার্ভার নষ্ট হলে ব্যাকআপও হারাবে। তাই মাঝে মাঝে ডাউনলোড করে অন্য কম্পিউটার বা ড্রাইভে রাখুন। রাতের ব্যাকআপ চালু রাখতে cPanel-এর Cron Jobs-এ উপরের লাইনটি একবার যোগ করতে হবে।</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
