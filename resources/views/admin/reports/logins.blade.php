@extends('admin.layouts.app',['title'=>@$title])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-box-arrow-in-right"></i></span><div><h5 class="erp-title">{{ __($title ?? 'Login History') }}</h5></div></div>
                </div>
                <div class="card-body">
                    <div class="table-responsive--sm table-responsive">
                        <table class="table">
                            <thead class="table-light">
                            <tr>
                                <th>@lang('User')</th>
                                <th>@lang('Login at')</th>
                                <th>@lang('IP')</th>
                                <th>@lang('Location')</th>
                                <th>@lang('Browser | OS')</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($loginLogs as $log)
                                <tr>

                                <td>
                                    <span class="fw-bold">{{ @$log->user->name }}</span>
                                    <br>
                                    {{-- was admin.buyers.detail, a route this project has never had, and
                                         users.username, a column it has never had --}}
                                    <span>
                                        <a href="{{ route(optional($log->user)->type === 'supplier' ? 'admin.suppliers.detail' : 'admin.customers.detail', $log->user_id) }}">
                                            {{ optional($log->user)->company_name ?: optional($log->user)->name }}
                                        </a>
                                    </span>
                                </td>

                                    <td>
                                        {{showDateTime($log->created_at) }} <br> {{diffForHumans($log->created_at) }}
                                    </td>



                                    <td>
                                        <span class="fw-bold">
                                        {{-- ReportController::loginIpHistory() exists but has no route;
                                             plain text until somebody wires one --}}
                                        {{ $log->user_ip }}
                                        </span>
                                    </td>

                                    <td>{{ __($log->city) }} <br> {{ __($log->country) }}</td>
                                    <td>
                                        {{ __($log->browser) }} <br> {{ __($log->os) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center text-muted" colspan="100%">{{ __($emptyMessage) }}</td>
                                </tr>
                            @endforelse

                            </tbody>
                        </table><!-- table end -->
                    </div>
                </div>
                @if ($loginLogs->hasPages())
                <div class="card-footer pagination-card-footer">
                    {{ paginateLinks($loginLogs) }}
                </div>
                @endif
            </div><!-- card end -->
        </div>


    </div>
    </div>
@endsection

@push('breadcrumb-plugins')
    @if(request()->routeIs('admin.report.login.history'))
        <x-search-form placeholder="Enter Username" />
    @endif
@endpush
@if(isset($ip))
    @push('breadcrumb-plugins')
        <a href="https://www.ip2location.com/{{ $ip }}" target="_blank" class="btn btn-primary">@lang('Lookup IP') {{ $ip }}</a>
    @endpush
@endif
