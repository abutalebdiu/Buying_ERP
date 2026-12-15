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
            ['Copy Elsewhere', $offsite['backup.offsite'] === 'off' ? __('Off') : strtoupper($offsite['backup.offsite']), $offsite['backup.offsite'] === 'off' ? __('Only on this server: :n files', ['n' => $onServer]) : ($lastOffsite ? __('Last sent :t', ['t' => $lastOffsite->offsite_at->diffForHumans()]) : __('Nothing sent yet')), 'bi-cloud-arrow-up', $offsite['backup.offsite'] === 'off' ? 'warning' : ($offsiteFailed ? 'danger' : 'success')],
            ['Failed in 7 Days', $failed + $offsiteFailed, $free !== false && $free !== null ? __(':g GB free on the disk', ['g' => number_format($free / 1073741824, 1)]) : '', 'bi-exclamation-octagon', $failed ? 'danger' : 'success'],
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
                @php
                    $o = $offsite;
                    $ftp = old('backup_offsite', $o['backup.offsite']) === 'ftp';
                    $s3 = old('backup_offsite', $o['backup.offsite']) === 's3';
                    $f = fn ($name, $label, $value, $type = 'text', $extra = '') => [$name, $label, $value, $type, $extra];
                @endphp
                <div class="card mt-3" id="offsite">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-cloud-arrow-up"></i></span>
                            <div><h5 class="erp-title">@lang('Keep a Copy Elsewhere')</h5><div class="erp-sub">@lang('A backup on the same server is lost with the server.')</div></div>
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="small mb-2">প্রতিটি ব্যাকআপ শেষ হলে একটি কপি নিজে থেকেই অন্য জায়গায় যাবে: অন্য একটি হোস্টিংয়ের FTP অ্যাকাউন্ট, অথবা S3-এর মতো ক্লাউড স্টোরেজ (Amazon S3, Cloudflare R2, Backblaze B2, Wasabi)। না পৌঁছালে পরের এক দিন প্রতি ঘণ্টায় আবার চেষ্টা করবে।</p>
                        @if (adminCan('admin.backup.offsite'))
                            <form method="POST" action="{{ route('admin.backup.offsite') }}" autocomplete="off">
                                @csrf
                                <div class="mb-2">
                                    <label class="form-label small mb-1" for="backup_offsite">@lang('Copy each backup to')</label>
                                    <select class="form-select form-select-sm @error('backup_offsite') is-invalid @enderror" id="backup_offsite" name="backup_offsite" onchange="document.querySelectorAll('[data-target-box]').forEach(b => b.classList.toggle('d-none', ! b.dataset.targetBox.split(' ').includes(this.value)))">
                                        @foreach (\App\Support\OffsiteBackup::TARGETS as $k => $label)
                                            <option value="{{ $k }}" @selected(old('backup_offsite', $o['backup.offsite']) === $k)>{{ __($label) }}</option>
                                        @endforeach
                                    </select>
                                    @error('backup_offsite')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div data-target-box="ftp" class="{{ $ftp ? '' : 'd-none' }}">
                                    @foreach ([
                                        $f('backup_ftp_host', 'FTP server', $o['backup.ftp_host'], 'text', 'placeholder="ftp.example.com"'),
                                        $f('backup_ftp_port', 'FTP port', $o['backup.ftp_port'], 'number', 'min="1" max="65535"'),
                                        $f('backup_ftp_user', 'FTP user name', $o['backup.ftp_user']),
                                        $f('backup_ftp_pass', 'FTP password', '', 'password', $secretSaved['backup.ftp_pass'] ? 'placeholder="' . e(__('Saved. Leave empty to keep it.')) . '"' : ''),
                                        $f('backup_ftp_path', 'Folder there', $o['backup.ftp_path'], 'text', 'placeholder="/erp-backups"'),
                                    ] as [$name, $label, $value, $type, $extra])
                                        <div class="mb-2">
                                            <label class="form-label small mb-1" for="{{ $name }}">{{ __($label) }}</label>
                                            <input type="{{ $type }}" class="form-control form-control-sm @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : old($name, $value) }}" {!! $extra !!} @if ($type === 'password') autocomplete="new-password" @endif>
                                            @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                    @endforeach
                                    <div class="mb-2">
                                        <label class="form-label small mb-1" for="backup_ftp_ssl">@lang('Encrypted (FTPS)')</label>
                                        <select class="form-select form-select-sm" id="backup_ftp_ssl" name="backup_ftp_ssl">
                                            <option value="1" @selected(old('backup_ftp_ssl', $o['backup.ftp_ssl']) === '1')>@lang('Yes (recommended)')</option>
                                            <option value="0" @selected(old('backup_ftp_ssl', $o['backup.ftp_ssl']) === '0')>@lang('No, plain FTP')</option>
                                        </select>
                                    </div>
                                </div>
                                <div data-target-box="s3" class="{{ $s3 ? '' : 'd-none' }}">
                                    @foreach ([
                                        $f('backup_s3_endpoint', 'S3 endpoint', $o['backup.s3_endpoint'], 'url', 'placeholder="https://s3.amazonaws.com"'),
                                        $f('backup_s3_region', 'Region', $o['backup.s3_region'], 'text', 'placeholder="us-east-1"'),
                                        $f('backup_s3_bucket', 'Bucket', $o['backup.s3_bucket']),
                                        $f('backup_s3_key', 'Access key ID', $o['backup.s3_key']),
                                        $f('backup_s3_secret', 'Secret access key', '', 'password', $secretSaved['backup.s3_secret'] ? 'placeholder="' . e(__('Saved. Leave empty to keep it.')) . '"' : ''),
                                        $f('backup_s3_prefix', 'Folder in the bucket', $o['backup.s3_prefix'], 'text', 'placeholder="erp-backups"'),
                                    ] as [$name, $label, $value, $type, $extra])
                                        <div class="mb-2">
                                            <label class="form-label small mb-1" for="{{ $name }}">{{ __($label) }}</label>
                                            <input type="{{ $type }}" class="form-control form-control-sm @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : old($name, $value) }}" {!! $extra !!} @if ($type === 'password') autocomplete="new-password" @endif>
                                            @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                    @endforeach
                                    <div class="form-text mb-2">Cloudflare R2: https://&lt;account-id&gt;.r2.cloudflarestorage.com, region auto। Backblaze B2: https://s3.&lt;region&gt;.backblazeb2.com। শুধু এই বাকেটে লেখার অনুমতি আছে এমন একটি আলাদা key দিন।</div>
                                </div>
                                <div class="mb-2 {{ $ftp || $s3 ? '' : 'd-none' }}" data-target-box="ftp s3">
                                    <label class="form-label small mb-1" for="backup_offsite_keep">@lang('Backups to keep there')</label>
                                    <input type="number" min="1" max="365" step="1" class="form-control form-control-sm @error('backup_offsite_keep') is-invalid @enderror" id="backup_offsite_keep" name="backup_offsite_keep" value="{{ old('backup_offsite_keep', $o['backup.offsite_keep']) }}" required>
                                    @error('backup_offsite_keep')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="form-text">পাসওয়ার্ড ও secret key এনক্রিপ্ট করে রাখা হয়, আর কখনো দেখানো হয় না। খালি রাখলে আগেরটাই থাকবে।</div>
                                <button class="btn btn-primary btn-sm mt-2"><i class="bi bi-check2"></i> @lang('Save Settings')</button>
                            </form>
                            @if ($o['backup.offsite'] !== 'off' && adminCan('admin.backup.offsitetest'))
                                <form method="POST" action="{{ route('admin.backup.offsitetest') }}" class="mt-2" onsubmit="this.querySelector('button').disabled = true">
                                    @csrf
                                    <button class="btn btn-outline-primary btn-sm"><i class="bi bi-plug"></i> @lang('Test Connection')</button>
                                </form>
                            @endif
                        @else
                            <p class="small mb-0">@lang('Copy each backup to'): <strong>{{ __(\App\Support\OffsiteBackup::TARGETS[$o['backup.offsite']] ?? $o['backup.offsite']) }}</strong></p>
                        @endif
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-clock-history"></i></span>
                            <div><h5 class="erp-title">@lang('Turn On the Nightly Run')</h5><div class="erp-sub">@lang('Once, in cPanel > Cron Jobs')</div></div>
                        </div>
                    </div>
                    <div class="card-body small">
                        <p class="mb-2">cPanel-এ Cron Jobs খুলে "Once Per Minute (* * * * *)" বেছে নিচের লাইনটি একবার যোগ করুন। এতেই রাতের ব্যাকআপ, অন্য জায়গায় কপি আর রিপোর্ট ইমেইল নিজে নিজে চলবে।</p>
                        <pre class="bg-light border rounded p-2 small mb-2" style="white-space:pre-wrap">* * * * * cd {{ base_path() }} && php artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1</pre>
                        <p class="mb-0 text-muted">@lang('If the host uses another PHP, write its full path instead of php, for example /usr/local/bin/php.')</p>
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-arrow-counterclockwise"></i></span>
                            <div><h5 class="erp-title">@lang('How to Restore')</h5><div class="erp-sub">@lang('Try it once on a spare database, so you know it works.')</div></div>
                        </div>
                    </div>
                    <div class="card-body small">
                        <ol class="ps-3 mb-2">
                            <li>ব্যাকআপের তালিকা থেকে <strong>Check File</strong> চাপুন: ফাইলটি পুরো আছে ও তৈরির পর বদলায়নি কিনা দেখে নেবে।</li>
                            <li>ফাইলটি ডাউনলোড করুন (.sql.gz)।</li>
                            <li>cPanel > MySQL Databases-এ একটি খালি টেস্ট ডাটাবেস বানান, তারপর phpMyAdmin-এ সেটি খুলে Import-এ ফাইলটি দিন (gz ফাইল সরাসরি নেয়)।</li>
                            <li>টেস্ট ডাটাবেসে টেবিল ও শেষ দিনের রেকর্ড আছে কিনা দেখুন। ঠিক থাকলে বুঝবেন ব্যাকআপ কাজের।</li>
                        </ol>
                        <p class="mb-1">@lang('With SSH, the same in one line:')</p>
                        <pre class="bg-light border rounded p-2 small mb-2" style="white-space:pre-wrap">gunzip &lt; FILE.sql.gz | mysql -u USER -p TEST_DATABASE</pre>
                        <p class="mb-0 text-danger">আসল ডাটাবেসে ফেরত আনার আগে এখনকার ডাটাবেসেরও একটি ব্যাকআপ নিন, কারণ ইমপোর্ট পুরনো টেবিল মুছে দিয়ে নতুন করে লেখে।</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
