{{-- On the employee's page: assets they hold now, their trips and their performance reviews. Expects $employee. --}}
@pushOnce('style-lib', 'erp-crud-css')
    <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}">
@endPushOnce
@php
    use App\Support\Hr;
    use Illuminate\Support\Facades\DB;
    $held = Hr::custodyReport(['employee_id' => $employee->id]);
    $returned = DB::table('asset_custodies as c')->join('assets as a', 'a.id', '=', 'c.asset_id')->whereNull('c.deleted_at')
        ->where('c.employee_id', $employee->id)->whereNotNull('c.returned_on')->orderByDesc('c.returned_on')->limit(5)
        ->get(['c.id', 'c.qty', 'c.given_on', 'c.returned_on', 'c.condition_in', 'a.id as asset_id', 'a.code', 'a.title']);
    $trips = DB::table('travel_requests')->whereNull('deleted_at')->where('employee_id', $employee->id)->orderByDesc('from_on')->limit(5)->get();
    $reviews = DB::table('performance_reviews')->whereNull('deleted_at')->where('employee_id', $employee->id)->orderByDesc('period')->limit(5)->get();
    $hiredFrom = DB::table('applicants as a')->join('job_posts as p', 'p.id', '=', 'a.job_post_id')->whereNull('a.deleted_at')
        ->where('a.employee_id', $employee->id)->first(['a.id', 'p.code', 'p.title']);
@endphp
<div class="card mt-3" id="employee-hr">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h6 class="mb-0"><i class="bi bi-person-workspace"></i> @lang('Assets, Trips and Reviews')</h6>
        <div class="d-flex flex-wrap gap-2">
            @if ($hiredFrom && adminCan('admin.applicant.show'))<a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.applicant.show', $hiredFrom->id) }}"><i class="bi bi-file-earmark-person"></i> @lang('Hired through :p', ['p' => $hiredFrom->code])</a>@endif
            @if (adminCan('admin.assetcustody.create'))<a class="btn btn-outline-primary btn-sm" href="{{ route('admin.assetcustody.create', ['employee_id' => $employee->id]) }}"><i class="bi bi-box-arrow-right"></i> @lang('Give Asset')</a>@endif
        </div>
    </div>
    <div class="card-body">
        @if ($employee->status !== 'Active' && $held->isNotEmpty())
            <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle"></i> @lang('This person is :s and still holds :n asset items. Take them back.', ['s' => __($employee->status), 'n' => $held->sum('qty')])</div>
        @endif
        <div class="row g-4">
            <div class="col-lg-6">
                <h6 class="small text-uppercase text-muted">@lang('Holds now') ({{ $held->sum('qty') }})</h6>
                <table class="table table-sm small align-middle mb-3">
                    <tbody>
                    @forelse ($held as $r)
                        <tr><td><a href="{{ route('admin.asset.show', $r->asset_id) }}">{{ $r->asset_code }}</a> {{ $r->asset_title }}</td><td class="text-center">{{ $r->qty }}</td><td class="text-nowrap">@lang('since') {{ \Carbon\Carbon::parse($r->given_on)->format('d M Y') }}</td></tr>
                    @empty
                        <tr><td class="text-muted">@lang('Holds no asset now.')</td></tr>
                    @endforelse
                    </tbody>
                </table>
                @if ($returned->isNotEmpty())
                    <h6 class="small text-uppercase text-muted">@lang('Returned lately')</h6>
                    <table class="table table-sm small align-middle mb-0">
                        <tbody>
                        @foreach ($returned as $r)
                            <tr><td><a href="{{ route('admin.asset.show', $r->asset_id) }}">{{ $r->code }}</a> {{ $r->title }}</td><td class="text-nowrap">{{ \Carbon\Carbon::parse($r->returned_on)->format('d M Y') }}</td><td>{{ Hr::label(Hr::RETURN_CONDITIONS, $r->condition_in) }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
            <div class="col-lg-6">
                <h6 class="small text-uppercase text-muted">@lang('Trips')</h6>
                <table class="table table-sm small align-middle mb-3">
                    <tbody>
                    @forelse ($trips as $t)
                        <tr><td><a href="{{ route('admin.travelrequest.show', $t->id) }}">{{ $t->code }}</a> {{ $t->destination }}</td><td class="text-nowrap">{{ \Carbon\Carbon::parse($t->from_on)->format('d M') }} - {{ \Carbon\Carbon::parse($t->to_on)->format('d M Y') }}</td><td>{!! Hr::badge(Hr::TRAVEL_STAGES, $t->stage) !!}</td></tr>
                    @empty
                        <tr><td class="text-muted">@lang('No trips.')</td></tr>
                    @endforelse
                    </tbody>
                </table>
                <h6 class="small text-uppercase text-muted">@lang('Performance reviews')</h6>
                <table class="table table-sm small align-middle mb-0">
                    <tbody>
                    @forelse ($reviews as $r)
                        <tr><td><a href="{{ route('admin.performancereview.show', $r->id) }}">{{ $r->period }}</a></td><td>{{ $r->score !== null ? rtrim(rtrim(number_format((float) $r->score, 2), '0'), '.') . '%' : '-' }} {{ $r->rating ? '· ' . __($r->rating) : '' }}</td><td>{!! Hr::badge(Hr::REVIEW_STAGES, $r->stage) !!}</td></tr>
                    @empty
                        <tr><td class="text-muted">@lang('No reviews.')</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
