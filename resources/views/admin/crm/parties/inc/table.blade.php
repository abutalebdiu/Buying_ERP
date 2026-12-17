{{-- The table alone, so the ajax endpoint can return just this. --}}
@php $typeLabels = \App\Http\Requests\Admin\Crm\PartyRequest::TYPES; @endphp
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Code')</th>
            <th>@lang('Company')</th>
            <th>@lang('Type')</th>
            <th>@lang('Contact')</th>
            <th>@lang('Country') · @lang('Currency')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($parties as $item)
            <tr>
                <td>{{ $parties->firstItem() + $loop->index }}</td>
                <td>{{ $item->code ?? '-' }}</td>
                <td><a href="{{ route('admin.party.show', $item->id) }}" class="fw-semibold">{{ $item->company_name }}</a>
                    @if ($item->short_company_name)<div class="text-muted small">{{ $item->short_company_name }}</div>@endif</td>
                <td><span class="badge bg-light text-dark border">@lang($typeLabels[$item->type ?? ''] ?? $item->type)</span>
                    @if ($item->is_bonded)<span class="badge bg-info-subtle text-info-emphasis border">@lang('Bonded')</span>@endif</td>
                <td>{{ $item->name }}
                    @if ($item->mobile)<div class="text-muted small">{{ $item->mobile }}</div>@endif</td>
                <td>{{ collect([optional($item->country)->name, optional($item->currency)->code])->filter()->implode(' · ') ?: '-' }}</td>
                <td><span class="badge bg-{{ $item->status ? 'success' : 'secondary' }}">{{ $item->status ? __('Active') : __('Inactive') }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.party.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.party.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.party.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No parties found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $parties->links() }}</div>
