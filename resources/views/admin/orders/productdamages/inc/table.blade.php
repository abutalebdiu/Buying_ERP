{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                <thead>
                    <tr>
                        <th>@lang('Action')</th>
                        <th>@lang('SL')</th>
                        <th>@lang('Product')</th>
                        <th>@lang('QTY')</th>
                        <th>@lang('Reason')</th>
                        <th>@lang('Entry By')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($productdamages as $item)
                    <tr>
                        <td>
                            <div class="btn-group">
                                <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a href="{{ route('admin.productdamage.edit', $item->id) }}">
                                            <i class="bi bi-pencil"></i> @lang('Edit')
                                        </a>
                                    </li>
                                    <li>
                                        <button class="dropdown-item text-danger confirmationBtn"
                                            data-question="@lang('Are you sure to remove this data from this list?')"
                                            data-action="{{ route('admin.productdamage.destroy', $item->id) }}">
                                            <i class="fa fa-trash-alt"></i> @lang('Remove')
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </td>
                        <td> {{ $productdamages->firstItem() + $loop->index }} </td>
                        <td> {{ optional($item->product)->name }}</td>
                        <td>{{ $item->qty }}</td>
                        <td>{{ $item->reason }}</td>
                        <td> {{ optional($item->entryuser)->name }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>

{{ $productdamages->links() }}
