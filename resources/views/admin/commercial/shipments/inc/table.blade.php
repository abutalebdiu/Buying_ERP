{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Shipment No.')</th>
            <th>@lang('Buyer')</th>
            <th>@lang('Factory')</th>
            <th>@lang('Ship Mode')</th>
            <th>@lang('Port of Discharge')</th>
            <th>@lang('Ex-Factory')</th>
            <th>@lang('ETD')</th>
            <th>@lang('B/L or AWB No.')</th>
            <th>@lang('Stage')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($shipments as $item)
            <tr>
                <td>{{ $shipments->firstItem() + $loop->index }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ collect([optional($item->buyer)->code, optional($item->buyer)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ collect([optional($item->factory)->code, optional($item->factory)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ __(\App\Support\OrderMerch::SHIP_MODES[$item->ship_mode ?? ''] ?? (string) $item->ship_mode) }}</td>
                <td>{{ collect([optional($item->dischargePort)->code, optional($item->dischargePort)->name])->filter()->implode(' - ') }}</td>
                <td>{{ optional($item->ex_factory_on)->format('d M Y') }}</td>
                <td>{{ optional($item->etd)->format('d M Y') }}</td>
                <td>{{ $item->bl_no }}</td>
                <td>{{ $item->stage_label }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.shipment.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.shipment.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.shipment.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.shipment.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.shipment.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Shipments found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $shipments->links() }}</div>
