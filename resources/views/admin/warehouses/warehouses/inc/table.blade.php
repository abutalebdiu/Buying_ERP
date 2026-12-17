{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('Code')</th>
                            <th>@lang('Name')</th>
                            <th>@lang('Kind')</th>
                            <th>@lang('Mobile')</th>
                            <th>@lang('Email')</th>
                            <th>@lang('Address')</th>
                            <th>@lang('Contact Person')</th>
                            <th>@lang('Contact Mobile')</th>
                            <th>@lang('Entry By')</th>
                            <th>@lang('Status')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($warehouses as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            @if (adminCan('admin.inventory.warehouse'))
                                            <li>
                                                <a href="{{ route('admin.inventory.warehouse', $item->id) }}">
                                                    <i class="bi bi-boxes"></i> @lang('Stock')
                                                </a>
                                            </li>
                                            @endif
                                            <li>
                                                <a href="{{ route('admin.warehouse.edit', $item->id) }}">
                                                    <i class="bi bi-pencil"></i> @lang('Edit')
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ $warehouses->firstItem() + $loop->index }} </td>
                                <td> {{ $item->code }}</td>
                                <td> {{ $item->name }}</td>
                                <td> {{ __(\App\Support\Inventory::WAREHOUSE_TYPES[$item->type ?? ''] ?? $item->type) }}</td>
                                <td> {{ $item->mobile }}</td>
                                <td> {{ $item->email }}</td>
                                <td> {{ $item->address }}</td>
                                <td> {{ $item->contact_person_name }}</td>
                                <td> {{ $item->contact_person_mobile }}</td>
                                <td> {{ optional($item->entryuser)->name }}</td>
                                <td>
                                    <span
                                        class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

{{ $warehouses->links() }}
