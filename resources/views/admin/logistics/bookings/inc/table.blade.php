{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Booking Ref.')</th>
            <th>@lang('Shipment')</th>
            <th>@lang('Forwarder')</th>
            <th>@lang('Booking No.')</th>
            <th>@lang('Booked On')</th>
            <th>@lang('Cargo Cut-off')</th>
            <th>@lang('Container Type')</th>
            <th class="text-end">@lang('Containers')</th>
            <th>@lang('ETD')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($bookings as $item)
            <tr>
                <td>{{ $bookings->firstItem() + $loop->index }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ $item->shipment?->code }}</td>
                <td>{{ collect([optional($item->forwarder)->code, optional($item->forwarder)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ $item->booking_no }}</td>
                <td>{{ optional($item->booked_on)->format('d M Y') }}</td>
                <td>{{ optional($item->cut_off)->format('d M Y h:i A') }}</td>
                <td>{{ __(\App\Support\Logistics::containerTypes()[$item->container_type ?? ''] ?? (string) $item->container_type) }}</td>
                <td class="text-end">{{ $item->container_qty }}</td>
                <td>{{ optional($item->etd)->format('d M Y') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.booking.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.booking.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.booking.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.booking.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.booking.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Bookings found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $bookings->links() }}</div>
