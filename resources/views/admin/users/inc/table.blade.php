{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>@lang('Action')</th>

                            <th>@lang('SL')</th>
                            <th>@lang('Company Name')</th>
                            <th>@lang('Email')</th>
                            <th>@lang('Phone')</th>
                            <th>@lang('Address')</th>
                            <th>@lang('Opening Payable')</th>
                            <th>@lang('Total Payable')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            @php
                                // $payables comes from User::payableMapFor(); the per-row call is
                                // kept as a fallback so any other caller of this view still works.
                                $payable = $payables[$user->id] ?? $user->payable($user->id);
                            @endphp
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.suppliers.detail', $user->id) }}">
                                                    <i class="las la-desktop"></i> @lang('Details')
                                                </a>
                                            </li>
                                            @if (adminCan('admin.reports.supplierledger'))
                                                <li>
                                                    <a href="{{ route('admin.reports.supplierledger', ['party' => $user->id]) }}">
                                                        <i class="fa fa-file-alt"></i> @lang('Ledger Statement')
                                                    </a>
                                                </li>
                                            @endif
                                            <li>
                                                <a href="{{ route('admin.suppliers.statement', $user->id) }}">
                                                    <i class="las la-desktop"></i> @lang('Statement')
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td>{{ $users->firstItem() + $loop->index }}</td>
                                <td class="text-start" style="white-space: normal; min-width: 160px">{{ $user->company_name }}</td>
                                <td style="white-space: normal; overflow-wrap: anywhere; min-width: 150px">{{ $user->email }}</td>
                                <td>{{ $user->mobile }}</td>
                                <td style="white-space: normal; min-width: 170px">{{ $user->address }}</td>
                                <td class="text-end pe-2">{{ number_format($user->opening, 2, '.', ',') }}</td>
                                <td class="text-end pe-2">{{ number_format((float) $payable, 2, '.', ',') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th></th>
                            <th colspan="5" class="text-end">@lang('Total')</th>
                            <th class="text-end pe-2">{{ number_format($totalOpening, 2) }}</th>
                            <th class="text-end pe-2">{{ number_format($totalPayable, 2) }}</th>
                        </tr>
                    </tfoot>
                </table>

{{ $users->links() }}
