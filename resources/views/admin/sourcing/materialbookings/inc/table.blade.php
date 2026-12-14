{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Booking No.')</th>
            <th>@lang('Order')</th>
            <th>@lang('Supplier')</th>
            <th>@lang('Material')</th>
            <th class="text-end">@lang('Qty')</th>
            <th>@lang('Unit')</th>
            <th class="text-end">@lang('Price')</th>
            <th>@lang('Currency')</th>
            <th>@lang('ETA')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($materialbookings as $item)
            <tr>
                <td>{{ $materialbookings->firstItem() + $loop->index }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ $item->order?->oid }}</td>
                <td>{{ collect([optional($item->supplier)->code, optional($item->supplier)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ collect([optional($item->product)->code, optional($item->product)->name])->filter()->implode(' - ') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->qty, 3, 2) }}</td>
                <td>{{ collect([optional($item->uom)->code, optional($item->uom)->name])->filter()->implode(' - ') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->price, 4, 2) }}</td>
                <td>{{ $item->currency?->code }}</td>
                <td>{{ optional($item->eta)->format('d M Y') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.materialbooking.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.materialbooking.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.materialbooking.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.materialbooking.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.materialbooking.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Material Bookings found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $materialbookings->links() }}</div>
