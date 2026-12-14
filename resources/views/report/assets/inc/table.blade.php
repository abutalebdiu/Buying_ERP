{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped" id="productsTable">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('Name')</th>
                            <th>@lang('Price')</th>
                            <th>@lang('QTY')</th>
                            <th>@lang('Purchase Date')</th>
                            <th>@lang('Expired Date')</th>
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
                                <td style="text-align: left"> {{ $item->title }} </td>
                                <td> {{ number_format($item->price, 2, '.', ',') }}</td>
                                <td> {{ $item->purchase_date }}</td>
                                <td> {{ $item->expired_date }}</td>
                                <td> {{ number_format($item->qty,0,'.',',') }}</td>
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
                            <th colspan=""></th>
                            <th>@lang('Total')</th>
                            <td>
                                {{ number_format($assets->sum('price'), 2, '.', ',') }}

                            </td>
                            <td> {{ number_format($assets->sum('qty'), 0, '.', ',') }}</td>
                            <td colspan="3"></td>
                        </tr>
                    </tfoot>
                </table>

{{ $assets->links() }}
