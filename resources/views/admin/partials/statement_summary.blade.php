{{--
    Who the party is and how their balance is arrived at.

    Expects: $party (User), $sheet (App\Lib\PartyBalanceSheet),
             $balanceLabel, $creditLabel
--}}
@php $address = \App\Lib\PartyStatement::address($party); @endphp

<div class="row g-3 mb-3">
    <div class="col-12 col-lg-5">
        <div class="card h-100 mb-0">
            <div class="card-body">
                <h5 class="mb-3">{{ $party->company_name ?: $party->name }}</h5>
                <table class="table table-sm mb-3">
                    <tr><th class="w-25">@lang('Contact')</th><td>{{ $party->name ?: '—' }}</td></tr>
                    <tr><th>@lang('Mobile')</th><td>{{ $party->mobile ?: '—' }}</td></tr>
                    <tr><th>@lang('Email')</th><td class="text-break">{{ $party->email ?: '—' }}</td></tr>
                    <tr><th>@lang('Address')</th><td style="white-space: normal">{{ $address ?: '—' }}</td></tr>
                </table>

                <small class="text-muted d-block">{{ __($sheet['balance'] < -0.004 ? $creditLabel : $balanceLabel) }}</small>
                <div class="fs-3 fw-bold {{ $sheet['balance'] > 0.004 ? 'text-danger' : 'text-success' }}">
                    {{ gs('cur_sym') }}{{ showAmount(abs($sheet['balance'])) }}
                </div>

                @if (abs($sheet['advance']) > 0.004)
                    <small class="text-muted">
                        @lang('Unused advance'): <strong>{{ gs('cur_sym') }}{{ showAmount($sheet['advance']) }}</strong>
                        (@lang('not in the balance until it is adjusted'))
                    </small>
                @endif
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card h-100 mb-0">
            <div class="card-body">
                <h6 class="mb-3">@lang('How the balance is made')</h6>
                <table class="table table-sm table-hover mb-0">
                    <tbody>
                        @foreach ($sheet['rows'] as $row)
                            {{-- The opening line always shows; a term that is nothing does not. --}}
                            @if ($loop->first || abs($row['amount']) > 0.004)
                                <tr>
                                    <td>{{ $loop->first ? '' : ($row['sign'] > 0 ? '+' : '−') }} {{ __($row['label']) }}</td>
                                    <td class="text-end">{{ showAmount($row['amount']) }}</td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td>= {{ __($sheet['balance'] < -0.004 ? $creditLabel : $balanceLabel) }}</td>
                            <td class="text-end">{{ showAmount(abs($sheet['balance'])) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
