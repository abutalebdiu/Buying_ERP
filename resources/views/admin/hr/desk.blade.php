@extends('admin.layouts.app', ['title' => 'HR & Admin Desk'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        use App\Support\Hr;
        use Carbon\Carbon;
        $d = fn ($v) => $v ? Carbon::parse($v)->format('d M Y') : '-';
        $openPosts = $posts->where('stage', 'open');
        $vacant = $openPosts->sum(fn ($p) => max(0, (int) $p->vacancies - $p->hired));
        $waiting = $trips->where('stage', 'pending');
        $toSettle = $trips->filter(fn ($t) => $t->to_settle);
        $expired = $papers->where('expired', true)->count();
        $cards = [
            ['Open Job Posts', $openPosts->count(), __(':n vacancies still to fill, :a applicants', ['n' => $vacant, 'a' => $openPosts->sum('applicants')]), 'bi-megaphone', 'info'],
            ['Trips Waiting', $waiting->count(), $toSettle->count() ? __(':n trips back and not settled', ['n' => $toSettle->count()]) : __('To approve or reject'), 'bi-airplane', $waiting->count() ? 'warning' : 'success'],
            ['Assets With People', $held->sum('qty'), $leavers->count() ? __(':n with people no longer active', ['n' => $leavers->count()]) : __('Held by :n people', ['n' => $held->pluck('employee_id')->unique()->count()]), 'bi-laptop', $leavers->count() ? 'danger' : 'primary'],
            ['Papers & Services Due', $papers->count() + $maint->count(), $expired ? __(':n vehicle papers already expired', ['n' => $expired]) : __('Within :n days', ['n' => Hr::alertDays()]), 'bi-calendar-x', $expired ? 'danger' : ($papers->count() + $maint->count() ? 'warning' : 'success')],
        ];
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        @include('admin.commercial.partials.cards')

        <div class="row g-3 mt-0">
            <div class="col-xl-8">
                {{-- ------------------------------------------------ recruitment --}}
                <div class="card" id="hr-posts">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-megaphone"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('Recruitment')</h5>
                                <div class="erp-sub">@lang('Open and on-hold posts, with applicants at each stage.')</div>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            @if (adminCan('admin.jobpost.create'))<a class="btn btn-outline-primary btn-sm" href="{{ route('admin.jobpost.create') }}"><i class="bi bi-plus-lg"></i> @lang('Job Post')</a>@endif
                            @if (adminCan('admin.applicant.create'))<a class="btn btn-outline-primary btn-sm" href="{{ route('admin.applicant.create') }}"><i class="bi bi-person-plus"></i> @lang('Applicant')</a>@endif
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($posts->isEmpty())
                            <p class="text-muted mb-0">@lang('No open job posts.')</p>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle small mb-0">
                                    <thead class="table-light">
                                    <tr><th>@lang('Post')</th><th>@lang('Department')</th><th class="text-center">@lang('Hired / Vacancies')</th><th>@lang('Applicants by Stage')</th><th>@lang('Closes On')</th></tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($posts as $p)
                                        @php $closing = $p->closes_on && $p->closes_on <= now()->addDays(Hr::alertDays())->toDateString(); @endphp
                                        <tr>
                                            <td class="text-start"><a href="{{ route('admin.jobpost.show', $p->id) }}">{{ $p->code }}</a> {{ $p->title }} {!! $p->stage !== 'open' ? Hr::badge(Hr::POST_STAGES, $p->stage) : '' !!}</td>
                                            <td class="text-start">{{ $p->department_name }}@if ($p->designation_name)<div class="text-muted">{{ $p->designation_name }}</div>@endif</td>
                                            <td class="text-center">{{ $p->hired }} / {{ $p->vacancies }}</td>
                                            <td class="text-start">
                                                @forelse ($p->by_stage as $st => $n)
                                                    <span class="badge bg-{{ Hr::BADGES[$st] ?? 'secondary' }}-subtle text-{{ Hr::BADGES[$st] ?? 'secondary' }}-emphasis border">{{ Hr::label(Hr::APPLICANT_STAGES, $st) }} {{ $n }}</span>
                                                @empty
                                                    <span class="text-muted">@lang('None yet')</span>
                                                @endforelse
                                            </td>
                                            <td class="text-nowrap text-start {{ $p->closes_on < $today ? 'text-danger' : ($closing ? 'text-warning-emphasis' : '') }}">{{ $d($p->closes_on) }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                        @if ($pipeline->isNotEmpty())
                            <h6 class="mt-3 mb-2 small text-uppercase text-muted">@lang('Interviews and offers')</h6>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle small mb-0">
                                    <tbody>
                                    @foreach ($pipeline as $a)
                                        <tr>
                                            <td class="text-start"><a href="{{ route('admin.applicant.show', $a->id) }}">{{ $a->name }}</a> <span class="text-muted">{{ $a->code }} {{ $a->title }}</span></td>
                                            <td class="text-start">{!! Hr::badge(Hr::APPLICANT_STAGES, $a->stage) !!}</td>
                                            <td class="text-start">
                                                @if ($a->stage === 'interview' && $a->interview_at) @lang('Interview') {{ Carbon::parse($a->interview_at)->format('d M Y h:i A') }}
                                                @elseif ($a->stage === 'offered') @lang('Offered BDT :s', ['s' => number_format((float) $a->offered_salary, 2)]) @if ($a->joining_on) · @lang('joining :d', ['d' => $d($a->joining_on)]) @endif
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

                {{-- ------------------------------------------------ trips --}}
                <div class="card mt-3" id="hr-trips">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-airplane"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('Office Travel')</h5>
                                <div class="erp-sub">@lang('Trips waiting for approval, and approved trips coming up or back but not settled.')</div>
                            </div>
                        </div>
                        @if (adminCan('admin.travelrequest.create'))<a class="btn btn-outline-primary btn-sm" href="{{ route('admin.travelrequest.create') }}"><i class="bi bi-plus-lg"></i> @lang('Trip')</a>@endif
                    </div>
                    <div class="card-body">
                        @if ($trips->isEmpty())
                            <p class="text-muted mb-0">@lang('No trips waiting.')</p>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle small mb-0">
                                    <thead class="table-light"><tr><th>@lang('Trip')</th><th>@lang('Employee')</th><th>@lang('Where')</th><th class="text-end">@lang('Advance')</th><th>@lang('Stage')</th></tr></thead>
                                    <tbody>
                                    @foreach ($trips as $t)
                                        <tr>
                                            <td class="text-start text-nowrap"><a href="{{ route('admin.travelrequest.show', $t->id) }}">{{ $t->code }}</a><div class="text-muted">{{ Carbon::parse($t->from_on)->format('d M') }} - {{ $d($t->to_on) }}</div></td>
                                            <td class="text-start">{{ $t->employee_name }}<div class="text-muted">{{ $t->emp_id }}</div></td>
                                            <td class="text-start">{{ $t->destination }}<div class="text-muted">{{ Hr::label(Hr::TRAVEL_MODES, $t->travel_mode) }}</div></td>
                                            <td class="text-end">{{ number_format((float) $t->advance, 2) }}</td>
                                            <td class="text-start text-nowrap">{!! Hr::badge(Hr::TRAVEL_STAGES, $t->stage) !!} @if ($t->to_settle)<div><span class="badge bg-danger">@lang('To settle')</span></div>@endif</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- ------------------------------------------------ assets with people --}}
                <div class="card mt-3" id="hr-assets">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-laptop"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('Assets With People')</h5>
                                <div class="erp-sub">@lang('Held longest first. People who are no longer active are marked; take those assets back.')</div>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            @if (adminCan('admin.assetcustody.create'))<a class="btn btn-outline-primary btn-sm" href="{{ route('admin.assetcustody.create') }}"><i class="bi bi-box-arrow-right"></i> @lang('Give Asset')</a>@endif
                            @if (adminCan('admin.hrdesk.custody'))<a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.hrdesk.custody') }}"><i class="bi bi-list-check"></i> @lang('Who Holds Which Asset')</a>@endif
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($held->isEmpty())
                            <p class="text-muted mb-0">@lang('No asset is with anyone now.')</p>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm align-middle small mb-0">
                                    <thead class="table-light"><tr><th>@lang('Asset')</th><th>@lang('With')</th><th class="text-center">@lang('Qty')</th><th>@lang('Since')</th></tr></thead>
                                    <tbody>
                                    @foreach ($held->sortByDesc(fn ($r) => ($r->employee_status !== 'Active' ? 100000 : 0) + $r->days)->take(8) as $r)
                                        <tr class="{{ $r->employee_status !== 'Active' ? 'table-danger' : '' }}">
                                            <td class="text-start"><a href="{{ route('admin.asset.show', $r->asset_id) }}">{{ $r->asset_code }}</a> {{ $r->asset_title }}</td>
                                            <td class="text-start">{{ $r->employee_name }} <div class="text-muted">{{ $r->department_name }}</div> @if ($r->employee_status !== 'Active')<span class="badge bg-danger">@lang($r->employee_status)</span>@endif</td>
                                            <td class="text-center">{{ $r->qty }}</td>
                                            <td class="text-nowrap text-start">{{ $d($r->given_on) }}<div class="text-muted">{{ trans_choice(':n day|:n days', $r->days, ['n' => $r->days]) }}</div></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                {{-- ------------------------------------------------ papers and services --}}
                <div class="card" id="hr-due">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-calendar-x"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('Papers & Services Due')</h5>
                                <div class="erp-sub">@lang('Vehicle papers expiring and asset services due within :n days.', ['n' => Hr::alertDays()])</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($papers->isEmpty() && $maint->isEmpty())
                            <p class="text-muted mb-0">@lang('Nothing due.')</p>
                        @endif
                        <ul class="list-unstyled small mb-0">
                            @foreach ($papers->sortBy('expires_on') as $p)
                                <li class="d-flex justify-content-between gap-2 py-1 border-bottom">
                                    <span><i class="bi bi-car-front"></i> <a href="{{ route('admin.vehicle.show', $p->vehicle_id) }}">{{ $p->reg_no }}</a> · @lang($p->paper)</span>
                                    <span class="text-nowrap {{ $p->expired ? 'text-danger fw-semibold' : 'text-warning-emphasis' }}">{{ $p->expired ? __('Expired') : __('Expires') }} {{ $d($p->expires_on) }}</span>
                                </li>
                            @endforeach
                            @foreach ($maint as $m)
                                <li class="d-flex justify-content-between gap-2 py-1 border-bottom">
                                    <span><i class="bi bi-tools"></i> <a href="{{ route('admin.asset.show', $m->asset_id) }}">{{ $m->code }}</a> {{ $m->title }}</span>
                                    <span class="text-nowrap {{ $m->next_due_on < $today ? 'text-danger fw-semibold' : 'text-warning-emphasis' }}">@lang('Service') {{ $d($m->next_due_on) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                {{-- ------------------------------------------------ holidays --}}
                <div class="card mt-3" id="hr-holidays">
                    <div class="card-header d-flex align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-calendar-heart"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('Coming Holidays')</h5>
                                <div class="erp-sub">@lang('Weekly offs are not listed here.')</div>
                            </div>
                        </div>
                        @if (adminCan('admin.holiday.index'))<a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.holiday.index') }}">@lang('All')</a>@endif
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled small mb-3">
                            @forelse ($holidays as $h)
                                <li class="d-flex justify-content-between py-1 border-bottom"><span>{{ $h->name }}</span><span class="text-nowrap">{{ Carbon::parse($h->holiday_on)->format('D, d M Y') }}</span></li>
                            @empty
                                <li class="text-muted">@lang('No holidays on the list ahead.')</li>
                            @endforelse
                        </ul>
                        @if (adminCan('admin.hrdesk.weekly'))
                            <form method="POST" action="{{ route('admin.hrdesk.weekly') }}" class="row g-2 align-items-end">
                                @csrf
                                <div class="col-4">
                                    <label class="form-label small mb-1" for="wk-year">@lang('Year')</label>
                                    <select id="wk-year" name="year" class="form-select form-select-sm">
                                        @foreach (range(now()->year, now()->year + 1) as $y)<option value="{{ $y }}" @selected(old('year') == $y)>{{ $y }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-8">
                                    <label class="form-label small mb-1">@lang('Weekly off')</label>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach ([5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday'] as $k => $v)
                                            <label class="form-check-label small"><input type="checkbox" class="form-check-input" name="weekdays[]" value="{{ $k }}" @checked(in_array($k, (array) old('weekdays', [5])))> @lang($v)</label>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="col-12"><button class="btn btn-outline-primary btn-sm w-100"><i class="bi bi-calendar-plus"></i> @lang('Add Weekly Offs for the Year')</button></div>
                            </form>
                        @endif
                    </div>
                </div>

                {{-- ------------------------------------------------ reviews --}}
                <div class="card mt-3" id="hr-reviews">
                    <div class="card-header d-flex align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-star-half"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('Performance Reviews')</h5>
                                <div class="erp-sub">@lang('Optional. Drafts are finalised by another user.')</div>
                            </div>
                        </div>
                        @if (adminCan('admin.performancereview.index'))<a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.performancereview.index') }}">@lang('All')</a>@endif
                    </div>
                    <div class="card-body d-flex gap-4">
                        <div><div class="fs-4 fw-semibold">{{ (int) ($reviews['draft'] ?? 0) }}</div><div class="small text-muted">@lang('Drafts')</div></div>
                        <div><div class="fs-4 fw-semibold">{{ (int) ($reviews['final'] ?? 0) }}</div><div class="small text-muted">@lang('Final')</div></div>
                    </div>
                </div>

                {{-- ------------------------------------------------ settings --}}
                <div class="card mt-3" id="hr-settings">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-sliders"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('HR & Admin Settings')</h5>
                                <div class="erp-sub">@lang('Used by this desk and by leave applications.')</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if (adminCan('admin.hrdesk.settings'))
                            <form method="POST" action="{{ route('admin.hrdesk.settings') }}">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label small mb-1" for="hr_alert_days">@lang('Days ahead to show expiring papers, services due and posts closing')</label>
                                    <input type="number" step="1" min="1" max="365" class="form-control form-control-sm @error('hr_alert_days') is-invalid @enderror" id="hr_alert_days" name="hr_alert_days" value="{{ old('hr_alert_days', $settings['hr.alert_days']) }}">
                                    @error('hr_alert_days')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="form-text">গাড়ির কাগজ (ফিটনেস, ট্যাক্স টোকেন, ইন্স্যুরেন্স, রুট পারমিট) মেয়াদ শেষ হওয়ার, সম্পদের সার্ভিসের আর নিয়োগ বিজ্ঞপ্তি বন্ধ হওয়ার কত দিন আগে থেকে এখানে দেখাবে।</div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small mb-1" for="hr_leave_skip_holidays">@lang('Leave counts working days only (skips the holiday list)')</label>
                                    <select class="form-select form-select-sm @error('hr_leave_skip_holidays') is-invalid @enderror" id="hr_leave_skip_holidays" name="hr_leave_skip_holidays">
                                        <option value="1" @selected((string) old('hr_leave_skip_holidays', $settings['hr.leave_skip_holidays']) === '1')>@lang('Yes: holidays and weekly offs are not counted')</option>
                                        <option value="0" @selected((string) old('hr_leave_skip_holidays', $settings['hr.leave_skip_holidays']) === '0')>@lang('No: every day of the leave is counted')</option>
                                    </select>
                                    <div class="form-text">হ্যাঁ দিলে ছুটির আবেদনে ছুটির দিনের তালিকার দিনগুলো (সাপ্তাহিক ছুটি সহ) গোনা হবে না, আর হাজিরায় সেই দিনগুলো Holiday/Weekend হিসেবে বসবে। না দিলে আগের মতো সব দিন গোনা হবে।</div>
                                </div>
                                <button class="btn btn-primary btn-sm"><i class="bi bi-check2"></i> @lang('Save Settings')</button>
                            </form>
                        @else
                            <p class="small text-muted mb-0">@lang('Alert days: :n. Leave skips holidays: :y.', ['n' => $settings['hr.alert_days'], 'y' => $settings['hr.leave_skip_holidays'] === '1' ? __('Yes') : __('No')])</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
