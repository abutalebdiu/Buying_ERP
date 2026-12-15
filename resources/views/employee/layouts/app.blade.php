{{--
    Employee panel layout (guard: employee).

    Deliberately built on the ADMIN assets rather than the public-site ones: the
    admin CSS already carries the table, form and card styling these screens
    need, and it is the stylesheet that is actually exercised every day.
--}}
@php
    // UX-05: select2 only on a screen that uses it (the child views have rendered by now).
    $needSelect2 = pageUsesAsset($__env->yieldContent('content') . $__env->yieldPushContent('style')
        . $__env->yieldPushContent('script'), 'select2');
@endphp
<!DOCTYPE html>
<html lang="{{ config('app.locale') }}"
      data-theme="{{ \App\Lib\Theme::mode() }}" style="--brand: {{ \App\Lib\Theme::color() }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <title>{{ __(@$pageTitle ?? '') }} - {{ gs('site_name') }}</title>

    <link rel="stylesheet" href="{{ assetv('assets/global/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ assetv('assets/admin/css/bootstrap-extended.css') }}">
    <link rel="stylesheet" href="{{ assetv('assets/global/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ assetv('assets/global/css/line-awesome.min.css') }}">
    {{-- bootstrap-icons 1.11.3 arrives through style.css (CDN, not on disk); the old 1.5.0 link was overridden by it. --}}
    <link rel="stylesheet" href="{{ assetv('assets/admin/css/style.css') }}">
    @include('partials.theme_head')
    {{-- select2, so the panel's dropdowns are searchable like the admin side's --}}
    @if ($needSelect2)
        <link rel="stylesheet" href="{{ assetv('assets/admin/css/select2.min.css') }}">
    @endif
    <style>
        .emp-menu { overflow-x: auto; background: var(--bs-body-bg); position: sticky; top: 0; z-index: 1020; }
        /* header buttons show only their icon on a phone */
        .navbar .btn > i { margin: 0; vertical-align: baseline; }
        .emp-link { white-space: nowrap; padding: .65rem .8rem; color: inherit; text-decoration: none; border-bottom: 3px solid transparent; }
        .emp-link:hover { color: var(--brand); }
        .emp-link.active { color: var(--brand); border-bottom-color: var(--brand); font-weight: 600; }
    </style>
    @stack('style')
</head>

<body>
    @php
        // [route, active pattern, icon, label]
        $menu = [
            ['employee.dashboard', 'employee.dashboard', 'bi-speedometer2', 'Dashboard'],
            ['employee.attendance.index', 'employee.attendance.*', 'bi-calendar-check', 'Attendance'],
            ['employee.leave.index', 'employee.leave.*', 'bi-calendar-x', 'Leave'],
            ['employee.requisition.index', 'employee.requisition.*', 'bi-box-seam', 'Requisition'],
            ['employee.conveyance.index', 'employee.conveyance.*', 'bi-signpost-2', 'Conveyance'],
            ['employee.expense.index', 'employee.expense.*', 'bi-receipt', 'Expense'],
            ['employee.money.index', 'employee.money.*', 'bi-wallet2', 'Advance & Loan'],
            ['employee.salary.index', 'employee.salary.*', 'bi-cash-coin', 'Salary'],
            ['employee.quotation.index', 'employee.quotation.*', 'bi-file-earmark-text', 'Quotation'],
            ['employee.serviceinvoice.index', 'employee.serviceinvoice.*', 'bi-tools', 'Service Bill'],
        ];
        // Requisitions and quotations are local-sale requests: shown under the export flow only to someone
        // who sent one earlier, so they can still open it (App\Support\OldSales).
        if (! \App\Support\OldSales::open() && ($me = auth('employee')->id())) {
            $menu = array_values(array_filter($menu, fn ($m) => match ($m[0]) {
                'employee.requisition.index' => \Illuminate\Support\Facades\DB::table('requisitions')->where('employee_id', $me)->exists(),
                'employee.quotation.index' => \Illuminate\Support\Facades\DB::table('quotations')->where('employee_id', $me)->exists(),
                default => true,
            }));
        }
    @endphp
    <nav class="navbar navbar-dark bg-dark">
        <div class="container-fluid px-3 px-md-4">
            <a class="navbar-brand me-auto text-truncate" style="max-width: 60%" href="{{ route('employee.dashboard') }}">
                {{ gs('site_name') }} <small class="opacity-75">@lang('Employee')</small>
            </a>

            @auth('employee')
                <div class="d-flex align-items-center gap-2">
                    @include('partials.theme_switcher')
                    <a href="{{ route('employee.profile') }}" class="btn btn-sm btn-outline-light" title="@lang('My Profile')">
                        <i class="bi bi-person-circle"></i> <span class="d-none d-md-inline">{{ auth('employee')->user()->name }}</span>
                    </a>
                    <form action="{{ route('employee.logout') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-light" title="@lang('Logout')">
                            <i class="bi bi-box-arrow-right"></i> <span class="d-none d-md-inline">@lang('Logout')</span>
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </nav>

    @auth('employee')
        @if (session()->has(\App\Http\Middleware\EmployeeAuthenticate::VIEWING))
            <div class="alert alert-warning rounded-0 mb-0 py-2 d-flex flex-wrap gap-2 align-items-center justify-content-between" role="alert">
                <span><i class="bi bi-eye"></i> @lang('Admin view: you are in the portal of')
                    <strong>{{ auth('employee')->user()->name }}</strong>. @lang('Anything you submit is recorded as theirs.')</span>
                <form action="{{ route('employee.logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-dark"><i class="bi bi-arrow-left"></i> @lang('Back to Admin')</button>
                </form>
            </div>
        @endif
        {{-- One row that scrolls sideways on a phone, so nothing hides behind a menu button. --}}
        <div class="emp-menu border-bottom">
            <div class="container-fluid px-3 px-md-4 d-flex gap-1">
                @foreach ($menu as [$route, $pattern, $icon, $label])
                    <a href="{{ route($route) }}" @class(['emp-link', 'active' => request()->routeIs($pattern)])
                       @if (request()->routeIs($pattern)) aria-current="page" @endif>
                        <i class="bi {{ $icon }}"></i> {{ __($label) }}
                    </a>
                @endforeach
            </div>
        </div>
    @endauth

    <main class="container-fluid px-4 py-4">
        @yield('content')
    </main>

    <script src="{{ assetv('assets/global/js/jquery.min.js') }}"></script>
    <script src="{{ assetv('assets/global/js/bootstrap.bundle.min.js') }}"></script>
    @include('partials.notify')
    @if ($needSelect2)
        <script src="{{ assetv('assets/admin/js/select2.min.js') }}"></script>
    @endif
    <script>
        $(function () {
            // bring the current section into view in the scrolling menu
            var active = document.querySelector('.emp-link.active');
            if (active) { active.parentNode.parentNode.scrollLeft = active.offsetLeft - 40; }

            @if ($needSelect2)
            // width:'100%' — a select2 built inside a hidden or fluid column
            // otherwise resolves its width to 0 and renders as a sliver.
            $('.select2').each(function () {
                var $el = $(this);
                $el.select2({
                    width: '100%',
                    placeholder: $el.data('placeholder') || $el.find('option[value=""]').first().text() || ''
                });
            });
            @endif
        });
    </script>
    {{-- One click, one request: stops a second submit of any POST form (FUN-03). --}}
    <script src="{{ assetv('assets/admin/js/submit-guard.js') }}"></script>
    @stack('script')
</body>

</html>
