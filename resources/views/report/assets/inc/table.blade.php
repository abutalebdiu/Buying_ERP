{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped" id="productsTable">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('Code')</th>
                            <th>@lang('Name')</th>
                            <th>@lang('Price')</th>
                            <th>@lang('QTY')</th>
                            <th>@lang('Purchase Date')</th>
                            <th>@lang('Expired Date')</th>
                            <th>@lang('With')</th>
                            <th>@lang('Status')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assets as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.asset.edit', $item->id) }}">
                                                    <i class="bi bi-pencil"></i> @lang('Edit')
                                                </a>
                                            </li>
                                            <li>
                                                <a href="{{ route('admin.asset.show', $item->id) }}">
                                                    <i class="bi bi-eye"></i> @lang('Show')
                                                </a>
                                            </li>
                                            <li>
                                                <button class="dropdown-item text-danger confirmationBtn"
                                                    data-action="{{ route('admin.asset.destroy', $item->id) }}"
                                                    data-question="@lang('Are you sure to Delete this Asset?')" type="button">
                                                    <i class="fa fa-trash"></i>@lang('Delete')
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ $assets->firstItem() + $loop->index }} </td>
                                <td class="text-nowrap"> {{ $item->code ?: '-' }} </td>
                                <td style="text-align: left"> {{ $item->title }} @if ($item->location)<small class="d-block text-muted">{{ $item->location }}</small>@endif</td>
                                <td> {{ number_format($item->price, 2, '.', ',') }}</td>
                                <td> {{ number_format($item->qty,0,'.',',') }}</td>
                                <td> {{ $item->purchase_date }}</td>
                                <td> {{ $item->expired_date }}</td>
                                @php $with = isset($holders) ? $holders->get($item->id, collect()) : collect(); @endphp
                                <td style="text-align: left">
                                    @forelse ($with as $h)
                                        <small class="d-block">{{ $h->name }}{{ $h->qty > 1 ? ' × ' . $h->qty : '' }}</small>
                                    @empty
                                        <small class="text-muted">@lang('In store')</small>
                                    @endforelse
                                </td>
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
                    <tfoot>
                        <tr>
                            <td></td>
                            <th colspan="2"></th>
                            <th>@lang('Total')</th>
                            <td>
                                {{ number_format($assets->sum('price'), 2, '.', ',') }}

                            </td>
                            <td> {{ number_format($assets->sum('qty'), 0, '.', ',') }}</td>
                            <td colspan="4"></td>
                        </tr>
                    </tfoot>
                </table>

{{ $assets->links() }}
