{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Factory')</th>
            <th>@lang('Evaluated On')</th>
            <th>@lang('Evaluation Type')</th>
            <th class="text-end">@lang('Score (out of 100)')</th>
            <th>@lang('Grade')</th>
            <th class="text-end">@lang('Capacity (pcs / month)')</th>
            <th class="text-end">@lang('Sewing Lines')</th>
            <th>@lang('Valid Until')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($factoryevaluations as $item)
            <tr>
                <td>{{ $factoryevaluations->firstItem() + $loop->index }}</td>
                <td>{{ collect([optional($item->factory)->code, optional($item->factory)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ optional($item->evaluated_on)->format('d M Y') }}</td>
                <td>{{ ['initial' => 'Initial (new factory)', 'periodic' => 'Periodic review', 'capacity' => 'Capacity check', 'technical' => 'Technical audit'][$item->type ?? ''] ?? $item->type }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->score, 4, 2) }}</td>
                <td>{{ ['A' => 'A - preferred', 'B' => 'B - approved', 'C' => 'C - approved with conditions', 'D' => 'D - not approved'][$item->grade ?? ''] ?? $item->grade }}</td>
                <td class="text-end">{{ $item->capacity_pcs_month }}</td>
                <td class="text-end">{{ $item->lines }}</td>
                <td>{{ optional($item->valid_until)->format('d M Y') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.factoryevaluation.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.factoryevaluation.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.factoryevaluation.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.factoryevaluation.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.factoryevaluation.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Factory Evaluations found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $factoryevaluations->links() }}</div>
