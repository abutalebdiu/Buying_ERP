{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Style')</th>
            <th>@lang('Order')</th>
            <th>@lang('Lab')</th>
            <th>@lang('Test')</th>
            <th>@lang('Sent On')</th>
            <th>@lang('Result On')</th>
            <th>@lang('Result')</th>
            <th>@lang('Report No.')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($labtests as $item)
            <tr>
                <td>{{ $labtests->firstItem() + $loop->index }}</td>
                <td>{{ optional($item->style)->style_no }}</td>
                <td>{{ $item->order?->oid }}</td>
                <td>{{ collect([optional($item->lab)->code, optional($item->lab)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ ['composition' => 'Fibre composition', 'color_fastness' => 'Colour fastness', 'shrinkage' => 'Dimensional stability (shrinkage)', 'pilling' => 'Pilling', 'strength' => 'Tensile / seam strength', 'weight' => 'Fabric weight (GSM)', 'ph' => 'pH value', 'azo' => 'Azo dyes / restricted chemicals', 'formaldehyde' => 'Formaldehyde', 'flammability' => 'Flammability', 'other' => 'Other'][$item->test_type ?? ''] ?? $item->test_type }}</td>
                <td>{{ optional($item->sent_on)->format('d M Y') }}</td>
                <td>{{ optional($item->result_on)->format('d M Y') }}</td>
                <td>{{ ['pending' => 'Waiting for result', 'pass' => 'Pass', 'fail' => 'Fail'][$item->result ?? ''] ?? $item->result }}</td>
                <td>{{ $item->report_no }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.labtest.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.labtest.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.labtest.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.labtest.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.labtest.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Lab Tests found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $labtests->links() }}</div>
