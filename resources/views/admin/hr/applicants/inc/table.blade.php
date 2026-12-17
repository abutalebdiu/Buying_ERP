{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Name')</th>
            <th>@lang('Job Post')</th>
            <th>@lang('Mobile')</th>
            <th>@lang('Applied On')</th>
            <th>@lang('Came Through')</th>
            <th>@lang('Stage')</th>
            <th>@lang('Interview At')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($applicants as $item)
            <tr>
                <td>{{ $applicants->firstItem() + $loop->index }}</td>
                <td>{{ $item->name }}</td>
                <td>{{ collect([optional($item->jobPost)->code, optional($item->jobPost)->title])->filter()->implode(' - ') }}</td>
                <td>{{ $item->phone }}</td>
                <td>{{ optional($item->applied_on)->format('d M Y') }}</td>
                <td>{{ ['website' => 'Company website', 'job_portal' => 'Job portal', 'referral' => 'Referral', 'walk_in' => 'Walk-in', 'agency' => 'Recruitment agency', 'social' => 'Social media', 'other' => 'Other'][$item->source ?? ''] ?? $item->source }}</td>
                <td>{{ \App\Support\Hr::label(\App\Support\Hr::APPLICANT_STAGES, $item->stage) }}</td>
                <td>{{ optional($item->interview_at)->format('d M Y h:i A') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.applicant.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.applicant.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.applicant.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.applicant.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.applicant.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Applicants found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $applicants->links() }}</div>
