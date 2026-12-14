{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('SL')</th>
                            <th>@lang('Date')</th>
                            <th class="text-wrap">@lang('Transaction No')</th>
                            <th class="text-wrap">@lang('Module')</th>
                            <th class="text-wrap">@lang('Module Invoice No')</th>
                            <th class="text-wrap">@lang('Payment Method')</th>
                            <th class="text-wrap">@lang('Mother Account')</th>
                            <th class="text-wrap">@lang('Pre Balance')</th>
                            <th class="text-wrap">@lang('Credit Amount')</th>
                            <th class="text-wrap">@lang('Debit Amount')</th>
                            <th class="text-wrap">No Credit/Debit <br> Amount (Advance)</th>
                            <th class="text-wrap">@lang('Main Amount')</th>
                            <th class="text-wrap">@lang('Post Balance')</th>
                            <th class="text-wrap">@lang('Type')</th>
                            <th class="text-wrap">@lang('Note')</th>
                            <th class="text-wrap">@lang('Client/Party')</th>
                            <th class="text-wrap">@lang('Entry User')</th>
                            <th class="text-wrap">@lang('Entry At')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactionhistories as $item)
                            <tr>
                                <td> {{ $transactionhistories->firstItem() + $loop->index }} </td>
                                <td> {{ Date('d-m-Y', strtotime($item->date)) }} </td>
                                <td> {{ $item->txt_no }} </td>
                                <td class="text-wrap"> {{ optional($item->moduletype)->name }}</td>
                                <td> {{ $item->invoice_no }}</td>
                                <td class="text-wrap"> {{ optional($item->paymentmethod)->name }}</td>
                                <td class="text-wrap"> {{ optional($item->account)->title }}</td>
                                <td> {{ number_format($item->pre_balance) }}</td>
                                <td>
                                    @if ($item->cdf_type == 'credit')
                                        {{ number_format($item->amount) }}
                                    @endif
                                </td>
                                <td>
                                    @if ($item->cdf_type == 'debit')
                                        {{ number_format($item->amount) }}
                                    @endif
                                </td>
                                <td> {{ number_format($item->advance_amount) }}</td>
                                <td> {{ number_format($item->main_amount) }}</td>
                                <td> {{ number_format($item->per_balance) }}</td>
                                <td> {{ $item->cdf_type }}</td>
                                <td class="text-wrap"> {{ $item->note }}</td>
                                <td>
                                    @if ($item->client_id)
                                        {{ optional($item->client)->name }} ({{ optional($item->client)->company_name }})
                                    @endif
                                </td>
                                <td>{{ optional($item->entryuser)->name }}</td>
                                <td>{{ $item->created_at }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">No Data Found</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="8">Total</th>
                            <th>{{ $transactionhistories->where('cdf_type', 'credit')->sum('amount') }}</th>
                            <th>{{ $transactionhistories->where('cdf_type', 'debit')->sum('amount') }}</th>
                            <th>{{ $transactionhistories->sum('advance_amount') }}</th>
                            <th>{{ $transactionhistories->sum('main_amount') }}</th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>

{{ $transactionhistories->links() }}
