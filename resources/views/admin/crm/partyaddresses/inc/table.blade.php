{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Party')</th>
            <th>@lang('Type')</th>
            <th>@lang('Address')</th>
            <th>@lang('Country')</th>
            <th>@lang('Port')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($partyaddresses as $item)
            <tr>
                <td>{{ $partyaddresses->firstItem() + $loop->index }}</td>
                <td>{{ collect([optional($item->user)->code, optional($item->user)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ ['bill_to' => 'Bill to', 'ship_to' => 'Ship to', 'notify' => 'Notify party', 'office' => 'Office', 'factory' => 'Factory', 'warehouse' => 'Warehouse'][$item->type ?? ''] ?? $item->type }}</td>
                <td>{{ \Illuminate\Support\Str::limit($item->address, 80) }}</td>
                <td>{{ optional($item->country)->name }}</td>
                <td>{{ collect([optional($item->port)->code, optional($item->port)->name])->filter()->implode(' - ') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.partyaddress.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.partyaddress.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.partyaddress.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.partyaddress.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.partyaddress.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Party Addresses found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $partyaddresses->links() }}</div>
