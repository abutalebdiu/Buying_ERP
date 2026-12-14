@extends('admin.layouts.app', ['title' => 'Cheque'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@push('breadcrumb-plugins')
    <a href="{{ route('admin.cheque.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> @lang('Register')
    </a>
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php $money = fn ($v) => number_format((float) $v, 2); @endphp

    <div class="row g-3 justify-content-center">
        <div class="col-12 col-xl-9">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-cash-stack"></i></span><div><h5 class="erp-title">{{ $cheque->cheque_no }}</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-{{ $cheque->statusTone() }}">{{ __($cheque->status) }}</span>
                        <span class="badge bg-{{ $cheque->direction === 'out' ? 'secondary' : 'primary' }}">
                            {{ $cheque->direction === 'out' ? __('Issued by us') : __('Received') }}
                        </span>
                </div>
                </div>

                <div class="card-body">
                    <div class="row g-3 mb-3">
                        @foreach ([
                            ['Amount', $money($cheque->amount)],
                            ['Cheque date', $cheque->cheque_date?->format('d M Y')],
                            ['Bank', $cheque->bank_name ?: '—'],
                            ['Party', $cheque->partyName() ?: '—'],
                            ['Clears through', $cheque->account?->title ?: '—'],
                            ['Recorded against', $cheque->moduletype?->name ?: ('module ' . $cheque->module_id)],
                        ] as [$label, $value])
                            <div class="col-6 col-md-4">
                                <div class="text-muted small">{{ __($label) }}</div>
                                <div class="fw-semibold">{{ $value }}</div>
                            </div>
                        @endforeach
                    </div>

                    <table class="table table-sm">
                        <tbody>
                            @foreach ([
                                ['Recorded', $cheque->created_at, $cheque->entryuser?->name],
                                ['Deposited', $cheque->deposited_at, null],
                                ['Cleared', $cheque->cleared_at, null],
                                ['Bounced', $cheque->bounced_at, null],
                                ['Last changed', $cheque->edit_at, $cheque->edituser?->name],
                            ] as [$label, $when, $who])
                                @if ($when)
                                    <tr>
                                        <th class="w-25">{{ __($label) }}</th>
                                        <td>{{ $when->format('d M Y, h:i A') }}{{ $who ? ' — ' . $who : '' }}</td>
                                    </tr>
                                @endif
                            @endforeach
                            @if ($cheque->note)
                                <tr><th>@lang('Note')</th><td style="white-space: normal">{{ $cheque->note }}</td></tr>
                            @endif
                        </tbody>
                    </table>

                    @if ($cheque->awaiting_reversal)
                        <div class="alert alert-danger">
                            <strong>@lang('This cheque bounced but its payment is still on the books.')</strong>
                            <div>
                                @lang('That kind of payment cannot be reversed from here, so remove it on its own screen and then mark this settled.')
                            </div>
                            <div class="mt-2 d-flex flex-wrap gap-2">
                                @if ($screen)
                                    <a href="{{ route($screen) }}" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-box-arrow-up-right"></i> @lang('Open that screen')
                                    </a>
                                @endif
                                <form action="{{ route('admin.cheque.settled', $cheque->id) }}" method="POST">
                                    @csrf
                                    <button class="btn btn-sm btn-danger">
                                        <i class="bi bi-check-all"></i> @lang('I have removed the payment')
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif

                    @if ($cheque->isOpen())
                        <div class="alert alert-light border">
                            @lang('Marking this cleared or bounced changes nothing about the balance by itself. Bouncing is different:')
                            @if ($reversible)
                                <strong>@lang('it will reverse the payment behind this cheque, because the money never arrived.')</strong>
                            @else
                                <strong>@lang('that payment cannot be reversed from here, so you will be asked to remove it yourself.')</strong>
                            @endif
                        </div>
                    @endif
                </div>

                @if ($cheque->isOpen() || $cheque->allows('reopen'))
                    <div class="card-footer">
                        @foreach ([
                            ['deposit', 'Into the bank', 'bi-bank', 'info', null],
                            ['clear', 'The bank cleared it', 'bi-check2-circle', 'success', null],
                            ['bounce', 'It bounced', 'bi-x-circle', 'danger',
                                'This reverses the payment behind the cheque. Continue?'],
                            ['cancel', 'Cancel the cheque', 'bi-slash-circle', 'outline-secondary',
                                'Cancel this cheque? It will be taken out of play.'],
                            ['reopen', 'Reopen it', 'bi-arrow-counterclockwise', 'outline-warning',
                                'Put this decided cheque back in play?'],
                        ] as [$action, $label, $icon, $tone, $confirm])
                            @if ($cheque->allows($action))
                                <form action="{{ route('admin.cheque.' . $action, $cheque->id) }}" method="POST"
                                      class="d-inline"
                                      @if ($confirm) onsubmit="return confirm('{{ __($confirm) }}')" @endif>
                                    @csrf
                                    <button class="btn btn-{{ $tone }}">
                                        <i class="bi {{ $icon }}"></i> {{ __($label) }}
                                    </button>
                                </form>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
    </div>
@endsection
