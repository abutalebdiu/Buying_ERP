{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Trip No.')</th>
            <th>@lang('Employee')</th>
            <th>@lang('Destination')</th>
            <th>@lang('Leaving On')</th>
            <th>@lang('Back On')</th>
            <th>@lang('Travel By')</th>
            <th class="text-end">@lang('Advance (BDT)')</th>
            <th>@lang('Stage')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($travelrequests as $item)
            <tr>
                <td>{{ $travelrequests->firstItem() + $loop->index }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ collect([optional($item->employee)->emp_id, optional($item->employee)->name])->filter()->implode(' - ') }}</td>
                <td>{{ $item->destination }}</td>
                <td>{{ optional($item->from_on)->format('d M Y') }}</td>
                <td>{{ optional($item->to_on)->format('d M Y') }}</td>
                <td>{{ ['air' => 'Air', 'train' => 'Train', 'bus' => 'Bus', 'launch' => 'Launch / ship', 'car' => 'Hired car', 'office_vehicle' => 'Office vehicle', 'other' => 'Other'][$item->travel_mode ?? ''] ?? $item->travel_mode }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->advance, 2, 2) }}</td>
                <td>{{ \App\Support\Hr::label(\App\Support\Hr::TRAVEL_STAGES, $item->stage) }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.travelrequest.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.travelrequest.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.travelrequest.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.travelrequest.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.travelrequest.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Office Travel found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $travelrequests->links() }}</div>
