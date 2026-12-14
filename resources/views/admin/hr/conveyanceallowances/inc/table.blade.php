{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>
                            <th>@lang('SL')</th>
                            <th>@lang('Employee')</th>
                            <th>@lang('Date')</th>
                            <th>@lang('Month')</th>
                            <th>@lang('Amount')</th>
                            <th>@lang('Note')</th>
                            <th>@lang('Status')</th>

                        </tr>
                    </thead>
                    <tbody>
                        @forelse($conveyanceallowances as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            @if ($item->approval_status === 'Pending')
                                                <li>
                                                    <a href="{{ route('admin.employeerequest.show', ['conveyance', $item->id]) }}">
                                                        <i class="fa fa-check"></i> @lang('Review')
                                                    </a>
                                                </li>
                                            @endif
                                            <li>
                                                <a href="{{ route('admin.conveyanceallowance.edit', $item->id) }}">
                                                    <i class="fa fa-edit"></i> @lang('Edit')
                                                </a>
                                            </li>
                                            <li>
                                                <a href="{{ route('admin.conveyanceallowance.show', $item->id) }}">
                                                    <i class="fa fa-eye"></i> @lang('Show')
                                                </a>
                                            </li>

                                            <li>
                                                <button class="dropdown-item text-danger confirmationBtn"
                                                    data-question="@lang('Are you sure to remove this data from this list?')"
                                                    data-action="{{ route('admin.conveyanceallowance.destroy', $item->id) }}">
                                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td> {{ $conveyanceallowances->firstItem() + $loop->index }} </td>
                                <td style="text-align: left"> <a href="{{ route('admin.conveyanceallowance.show', $item->id) }}"> {{ optional($item->employee)->name }} </a>  </td>
                                <td> {{ Date('d-m-Y', strtotime($item->date)) }}</td>
                                <td> {{ optional($item->month)->name }} - {{ optional($item->yearname)->name }} </td>

                                <td style="text-align: right;padding-right:10px">
                                    {{ number_format($item->amount, 2, '.', ',') }}</td>
                                <td style="white-space: normal">
                                    @if ($item->from_place) <strong class="d-block">{{ $item->from_place }} → {{ $item->to_place }}</strong> @endif
                                    {{ trim($item->transport . ' · ' . $item->note, ' ·') }}
                                </td>
                                <td>
                                    @if ($item->approval_status === 'Pending')
                                        <a href="{{ route('admin.employeerequest.show', ['conveyance', $item->id]) }}" class="badge bg-warning text-dark">@lang('Waiting approval')</a>
                                    @elseif ($item->approval_status === 'Rejected')
                                        <span class="badge bg-danger">@lang('Rejected')</span>
                                    @else
                                        <span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span>
                                    @endif
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">No Data Found</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="5">@lang('Total')</th>
                            <th style="text-align: right;padding-right:10px">
                                {{ number_format($totalAmount, 2) }}</th>
                            <th colspan="2"></th>
                        </tr>
                    </tfoot>
                </table>

{{ $conveyanceallowances->links() }}
