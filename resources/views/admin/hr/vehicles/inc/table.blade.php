{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Registration No.')</th>
            <th>@lang('Make & Model')</th>
            <th>@lang('Driver')</th>
            <th>@lang('Fitness Expires On')</th>
            <th>@lang('Tax Token Expires On')</th>
            <th>@lang('Insurance Expires On')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($vehicles as $item)
            <tr>
                <td>{{ $vehicles->firstItem() + $loop->index }}</td>
                <td>{{ $item->reg_no }}</td>
                <td>{{ $item->model }}</td>
                <td>{{ collect([optional($item->driver)->emp_id, optional($item->driver)->name])->filter()->implode(' - ') }}</td>
                <td>{{ optional($item->fitness_expires_on)->format('d M Y') }}</td>
                <td>{{ optional($item->tax_token_expires_on)->format('d M Y') }}</td>
                <td>{{ optional($item->insurance_expires_on)->format('d M Y') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.vehicle.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.vehicle.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.vehicle.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.vehicle.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.vehicle.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Vehicles found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $vehicles->links() }}</div>
