{{--
    A job post: how many are hired against the vacancies, applicants at each stage, and the list of applicants.
    Expects $item (the job post).
--}}
@php
    use App\Support\Hr;
    use Illuminate\Support\Facades\DB;
    $apps = DB::table('applicants')->whereNull('deleted_at')->where('job_post_id', $item->id)
        ->orderByRaw("FIELD(stage, 'offered', 'interview', 'shortlisted', 'applied', 'hired', 'rejected', 'withdrawn')")->orderBy('applied_on')->get();
    $byStage = $apps->countBy('stage');
    $hired = (int) ($byStage['hired'] ?? 0);
    $left = max(0, (int) $item->vacancies - $hired);
    $closes = $item->closes_on;
    $cards = [
        ['Stage', Hr::label(Hr::POST_STAGES, $item->stage), $item->stage === 'closed' && $item->closed_reason ? $item->closed_reason : ($closes ? __('Applications close :d', ['d' => $closes->format('d M Y')]) : __('No closing date')), 'bi-flag', Hr::BADGES[$item->stage ?? ''] ?? 'secondary'],
        ['Hired', $hired . ' / ' . (int) $item->vacancies, $left ? __(':n still to fill', ['n' => $left]) : __('All vacancies filled'), 'bi-person-check', $left ? 'warning' : 'success'],
        ['Applicants', $apps->count(), __(':i at interview, :o offered', ['i' => (int) ($byStage['interview'] ?? 0), 'o' => (int) ($byStage['offered'] ?? 0)]), 'bi-people', 'info'],
        ['Salary Range (BDT)', $item->salary_from || $item->salary_to ? number_format((float) $item->salary_from) . ' - ' . number_format((float) $item->salary_to) : '-', Hr::label(Hr::EMPLOYMENT_TYPES, $item->employment_type), 'bi-cash', 'secondary'],
    ];
@endphp
<div class="mt-3">@include('admin.commercial.partials.cards')</div>

<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-3">
            <span class="erp-icon"><i class="bi bi-people"></i></span>
            <div>
                <h5 class="erp-title">@lang('Applicants')</h5>
                <div class="erp-sub">@lang('Hire an applicant from their page once they have an offer; that makes the employee record.')</div>
            </div>
        </div>
        @if (adminCan('admin.applicant.create') && in_array($item->stage, ['open', 'on_hold'], true))
            <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.applicant.create', ['job_post_id' => $item->id]) }}"><i class="bi bi-person-plus"></i> @lang('Add Applicant')</a>
        @endif
    </div>
    <div class="card-body">
        @if ($apps->isEmpty())
            <p class="text-muted mb-0">@lang('No applicants yet.')</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle small mb-0">
                    <thead class="table-light"><tr><th>@lang('Name')</th><th>@lang('Applied')</th><th>@lang('Experience')</th><th class="text-end">@lang('Expected (BDT)')</th><th>@lang('Stage')</th></tr></thead>
                    <tbody>
                    @foreach ($apps as $a)
                        <tr>
                            <td class="text-start"><a href="{{ route('admin.applicant.show', $a->id) }}">{{ $a->name }}</a>@if ($a->current_company)<div class="text-muted">{{ $a->current_company }}</div>@endif</td>
                            <td class="text-nowrap text-start">{{ $a->applied_on ? \Carbon\Carbon::parse($a->applied_on)->format('d M Y') : '-' }}</td>
                            <td class="text-start">{{ $a->experience_years !== null ? __(':n yrs', ['n' => rtrim(rtrim((string) $a->experience_years, '0'), '.')]) : '-' }}</td>
                            <td class="text-end">{{ $a->expected_salary !== null ? number_format((float) $a->expected_salary) : '-' }}</td>
                            <td class="text-start">{!! Hr::badge(Hr::APPLICANT_STAGES, $a->stage) !!}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
