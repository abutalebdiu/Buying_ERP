{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th class="text-end">@lang('Delivery No')</th>
            <th>@lang('Order Line')</th>
            <th>@lang('Ex Factory On')</th>
            <th>@lang('ETD')</th>
            <th class="text-end">@lang('Qty')</th>
            <th>@lang('Ship Mode')</th>
            <th>@lang('Destination Port')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($orderdeliveries as $item)
            <tr>
                <td>{{ $orderdeliveries->firstItem() + $loop->index }}</td>
                <td class="text-end">{{ $item->delivery_no }}</td>
                <td>{{ optional($item->orderDetail)->id }}</td>
                <td>{{ optional($item->ex_factory_on)->format('d M Y') }}</td>
                <td>{{ optional($item->etd)->format('d M Y') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->qty, 3, 2) }}</td>
                <td>{{ ['sea' => 'Sea', 'air' => 'Air', 'sea_air' => 'Sea-air', 'road' => 'Road', 'courier' => 'Courier'][$item->ship_mode ?? ''] ?? $item->ship_mode }}</td>
                <td>{{ collect([optional($item->destinationPort)->code, optional($item->destinationPort)->name])->filter()->implode(' - ') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.orderdelivery.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.orderdelivery.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.orderdelivery.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.orderdelivery.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.orderdelivery.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Order Deliveries found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $orderdeliveries->links() }}</div>
