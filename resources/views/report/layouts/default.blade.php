{{--
    The report header: title, print button, and the date filter.

    The date filter used to be a link at the top that opened a modal, which then
    opened a SECOND modal for a custom range. It is an ordinary search bar now —
    two date boxes and a Search button, in the place every other list in the
    admin panel puts its filters.

    The boxes post `start_date` / `end_date`, which ProcessByDate reads directly,
    so the bar works with JavaScript off. The quick-select only fills the two
    boxes; it is a convenience, not a separate mechanism.

    `$range_date` is the range the controller actually resolved ("<from>to<to>"),
    so the boxes always show what the report was run with — including the default
    when nothing was asked for.
--}}
@php
    $resolvedRange = explode('to', $range_date ?? '');
    $reportFrom = trim(substr($resolvedRange[0] ?? '', 0, 10));
    $reportTo = trim(substr($resolvedRange[1] ?? '', 0, 10));

    // Falls back to the same default ProcessByDate applies, so the bar and the
    // report can never disagree about what period is being shown.
    $reportFrom = $reportFrom !== '' ? $reportFrom : date('Y-m-01');
    $reportTo = $reportTo !== '' ? $reportTo : date('Y-m-t');
@endphp

<section>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
        <h5 class="mb-0">{{ @$title }}</h5>
        <a href="javascript:void(0)" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal"
            data-bs-target="#printModal">
            <i class="fa fa-print"></i> @lang('Report Print')
        </a>
    </div>

    <div class="card mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route($url) }}" class="row g-2 align-items-end" id="reportFilterForm">
                <div class="col-6 col-md-3">
                    <label class="form-label mb-1 small" for="reportStartDate">@lang('Start Date')</label>
                    <input type="date" name="start_date" id="reportStartDate" class="form-control form-control-sm"
                        value="{{ $reportFrom }}" required>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label mb-1 small" for="reportEndDate">@lang('End Date')</label>
                    <input type="date" name="end_date" id="reportEndDate" class="form-control form-control-sm"
                        value="{{ $reportTo }}" required>
                </div>

                <div class="col-12 col-md-3">
                    <label class="form-label mb-1 small" for="reportPreset">@lang('Quick Select')</label>
                    <select class="form-select form-select-sm" id="reportPreset">
                        <option value="">@lang('Choose a period')</option>
                        <option value="today">@lang('Today')</option>
                        <option value="yesterday">@lang('Yesterday')</option>
                        <option value="this_week">@lang('This Week')</option>
                        <option value="this_month">@lang('This Month')</option>
                        <option value="last_month">@lang('Last Month')</option>
                        <option value="this_year">@lang('This Year')</option>
                    </select>
                </div>

                <div class="col-12 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill">
                        <i class="fa fa-search"></i> @lang('Search')
                    </button>
                    <a href="{{ route($url) }}" class="btn btn-outline-secondary btn-sm"
                        title="@lang('Back to this month')">
                        @lang('Reset')
                    </a>
                </div>
            </form>
        </div>
    </div>
</section>

@include('report.layouts.print', ['url' => $url])

@push('script')
    <script>
        (function () {
            "use strict";

            var preset = document.getElementById('reportPreset');
            if (!preset) { return; }

            function iso(d) {
                // Local date, not toISOString() — that shifts to UTC and can hand
                // back the previous day for anyone east of Greenwich.
                var m = String(d.getMonth() + 1).padStart(2, '0');
                var day = String(d.getDate()).padStart(2, '0');
                return d.getFullYear() + '-' + m + '-' + day;
            }

            var ranges = {
                today: function () { var t = new Date(); return [t, t]; },
                yesterday: function () {
                    var t = new Date(); t.setDate(t.getDate() - 1); return [t, t];
                },
                this_week: function () {
                    var t = new Date(), s = new Date();
                    s.setDate(t.getDate() - t.getDay());   // week starts Sunday, as the old filter did
                    return [s, t];
                },
                this_month: function () {
                    var t = new Date();
                    return [new Date(t.getFullYear(), t.getMonth(), 1),
                            new Date(t.getFullYear(), t.getMonth() + 1, 0)];
                },
                last_month: function () {
                    var t = new Date();
                    return [new Date(t.getFullYear(), t.getMonth() - 1, 1),
                            new Date(t.getFullYear(), t.getMonth(), 0)];
                },
                this_year: function () {
                    var t = new Date();
                    return [new Date(t.getFullYear(), 0, 1), new Date(t.getFullYear(), 11, 31)];
                }
            };

            preset.addEventListener('change', function () {
                var build = ranges[this.value];
                if (!build) { return; }

                var pair = build();
                document.getElementById('reportStartDate').value = iso(pair[0]);
                document.getElementById('reportEndDate').value = iso(pair[1]);
                document.getElementById('reportFilterForm').submit();
            });
        })();
    </script>
@endpush
