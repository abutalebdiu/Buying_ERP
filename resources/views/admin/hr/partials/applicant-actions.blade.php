{{--
    An applicant's CV (kept outside public/, opened only through the app) and the Hire step, which makes the
    employee record. Expects $item (the applicant).
--}}
@php
    use App\Support\Hr;
    $post = $item->jobPost;
    $hiredCount = $post ? \App\Models\HR\Applicant::where('job_post_id', $post->id)->where('stage', 'hired')->count() : 0;
    $canHire = $item->stage === 'offered' && $post && ! in_array($post->stage, ['closed', 'filled'], true) && $hiredCount < (int) $post->vacancies;
@endphp
<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-3">
            <span class="erp-icon"><i class="bi bi-person-badge"></i></span>
            <div>
                <h5 class="erp-title">@lang('CV and Hiring')</h5>
                <div class="erp-sub">{!! Hr::badge(Hr::APPLICANT_STAGES, $item->stage) !!} @if ($post) {{ $post->code }} {{ $post->title }} · @lang(':h of :v hired', ['h' => $hiredCount, 'v' => (int) $post->vacancies]) @endif</div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($item->cv_path && adminCan('admin.hrdesk.cv'))
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.hrdesk.cv', $item->id) }}" target="_blank" rel="noopener"><i class="bi bi-file-earmark-person"></i> @lang('Open CV')</a>
            @endif
            @if ($item->employee_id && adminCan('admin.employee.show'))
                <a class="btn btn-success btn-sm" href="{{ route('admin.employee.show', $item->employee_id) }}"><i class="bi bi-person-check"></i> @lang('Employee Record')</a>
            @endif
        </div>
    </div>
    <div class="card-body">
        <div class="row g-4">
            @if (adminCan('admin.hrdesk.cvupload') && $item->stage !== 'hired')
                <div class="col-lg-5">
                    <form method="POST" action="{{ route('admin.hrdesk.cvupload', $item->id) }}" enctype="multipart/form-data">
                        @csrf
                        <label class="form-label small mb-1" for="cv">{{ $item->cv_path ? __('Replace CV') : __('Upload CV') }} <span class="text-muted">(PDF, DOC, DOCX · @lang('up to 5 MB'))</span></label>
                        <div class="input-group input-group-sm">
                            <input type="file" id="cv" name="cv" accept=".pdf,.doc,.docx" required class="form-control @error('cv') is-invalid @enderror">
                            <button class="btn btn-outline-primary"><i class="bi bi-upload"></i> @lang('Upload')</button>
                            @error('cv')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </form>
                </div>
            @endif
            <div class="col-lg-7">
                @if ($item->stage === 'hired')
                    <p class="mb-0 small"><i class="bi bi-check-circle text-success"></i> @lang('Hired on :d. The application stays as it was.', ['d' => optional($item->joining_on)->format('d M Y') ?: '-'])</p>
                @elseif ($canHire && adminCan('admin.hrdesk.hire'))
                    @error('stage')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
                    <form method="POST" action="{{ route('admin.hrdesk.hire', $item->id) }}" class="row g-2 align-items-end" onsubmit="return confirm('@lang('Hire this applicant and make the employee record?')')">
                        @csrf
                        <div class="col-md-4">
                            <label class="form-label small mb-1" for="emp_id">@lang('Employee ID') <span class="text-danger">*</span></label>
                            <input type="text" id="emp_id" name="emp_id" maxlength="40" required value="{{ old('emp_id') }}" class="form-control form-control-sm @error('emp_id') is-invalid @enderror">
                            @error('emp_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1" for="joining_on">@lang('Joining Date') <span class="text-danger">*</span></label>
                            <input type="date" id="joining_on" name="joining_on" required value="{{ old('joining_on', optional($item->joining_on)->toDateString()) }}" class="form-control form-control-sm @error('joining_on') is-invalid @enderror">
                            @error('joining_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1" for="salary">@lang('Salary (BDT)') <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" id="salary" name="salary" required value="{{ old('salary', $item->offered_salary) }}" class="form-control form-control-sm @error('salary') is-invalid @enderror">
                            @error('salary')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        @foreach (['mobile', 'email'] as $f)
                            @error($f)<div class="col-12"><div class="text-danger small">{{ $message }}</div></div>@enderror
                        @endforeach
                        <div class="col-12"><button class="btn btn-primary btn-sm"><i class="bi bi-person-check"></i> @lang('Hire and Make Employee')</button>
                            <span class="small text-muted ms-2">@lang('Name, mobile, email, department and designation come from the application and the post.')</span></div>
                    </form>
                @elseif ($item->stage === 'offered')
                    @error('stage')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
                    <p class="mb-0 small text-muted">@lang('This post cannot take anyone more (it is closed, filled, or every vacancy is hired).')</p>
                @else
                    <p class="mb-0 small text-muted">@lang('Hiring opens once the applicant is at Offered. Edit the application to move the stage.')</p>
                @endif
            </div>
        </div>
    </div>
</div>
