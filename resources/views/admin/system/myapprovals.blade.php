@extends('admin.layouts.app', ['title' => 'My Approvals'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        $total = collect($groups)->sum(fn ($g) => $g['rows']->count() + ($g['more'] ?? 0));
        $mineTotal = collect($mine)->sum(fn ($g) => $g['rows']->count());
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-check2-square"></i></span>
                    <div><h5 class="erp-title">@lang('Waiting for Me') <span class="badge bg-{{ $total ? 'danger' : 'success' }} ms-1">{{ $total }}</span></h5>
                        <div class="erp-sub">@lang('Things another person made that you can approve, verify or post. Open one to act on it.')</div></div>
                </div>
            </div>
            <div class="card-body">
                @if (empty($groups))
                    <div class="erp-empty py-4 text-center text-success"><i class="bi bi-check2-circle"></i> @lang('Nothing is waiting for you.')</div>
                @endif
                @foreach ($groups as $g)
                    <h6 class="mt-3 mb-2"><i class="{{ $g['icon'] }}"></i> @lang($g['label'])
                        <span class="badge bg-light text-dark">{{ $g['rows']->count() + ($g['more'] ?? 0) }}</span>
                        <small class="text-muted fw-normal">· @lang('to') @lang($g['action'])</small></h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-2">
                            <thead class="table-light"><tr><th>@lang('Record')</th><th>@lang('Details')</th><th>@lang('Made By')</th><th>@lang('Since')</th><th class="text-end">@lang('Action')</th></tr></thead>
                            <tbody>
                            @foreach ($g['rows'] as $r)
                                <tr>
                                    <td class="fw-semibold">{{ $r->ref }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit((string) $r->about, 90) }}</td>
                                    <td>{{ $r->by ?: '—' }}</td>
                                    <td>{{ $r->since ? \Carbon\Carbon::parse($r->since)->diffForHumans() : '—' }}</td>
                                    <td class="text-end"><a href="{{ $r->url }}" class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-up-right"></i> @lang('Open')</a></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        @if (! empty($g['more']))
                            <div class="small text-muted mb-2">@lang('and :n more', ['n' => $g['more']]) · <a href="{{ route('admin.employeerequest.index') }}">@lang('Employee Requests')</a></div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header d-flex align-items-center gap-3">
                <span class="erp-icon"><i class="bi bi-hourglass-split"></i></span>
                <div><h5 class="erp-title">@lang('Made by Me, Waiting') <span class="badge bg-light text-dark ms-1">{{ $mineTotal }}</span></h5>
                    <div class="erp-sub">@lang('Your entries that need another person. Ask a colleague to open them.')</div></div>
            </div>
            <div class="card-body">
                @if (empty($mine))
                    <div class="erp-empty py-3 text-center text-muted"><i class="bi bi-inbox"></i> @lang('Nothing of yours is waiting.')</div>
                @endif
                @foreach ($mine as $g)
                    <h6 class="mt-3 mb-2"><i class="{{ $g['icon'] }}"></i> @lang($g['label']) <span class="badge bg-light text-dark">{{ $g['rows']->count() }}</span></h6>
                    <ul class="list-unstyled small mb-2">
                        @foreach ($g['rows'] as $r)
                            <li class="py-1 border-bottom"><a href="{{ $r->url }}">{{ $r->ref }}</a>
                                <span class="text-muted">{{ \Illuminate\Support\Str::limit((string) $r->about, 80) }} · {{ $r->since ? \Carbon\Carbon::parse($r->since)->diffForHumans() : '' }}</span></li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </div>
    </div>
@endsection
