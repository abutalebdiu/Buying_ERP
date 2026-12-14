@extends('admin.layouts.app', ['title' => 'Account Statement'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-file-earmark-text"></i></span><div><h5 class="erp-title">@lang('Account Statement')</h5></div></div>

            <span class="badge bg-success">
                @lang('Available Balance'):
                {{ gs('cur_sym') }}{{ number_format($account->balance($account->id), 2) }}
            </span>

            <a href="{{ route('admin.account.edit', $account->id) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-pencil"></i> @lang('Edit')
            </a>
            <a href="{{ route('admin.account.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-list-ul"></i> @lang('Account List')
            </a>
        </div>

        <div class="card-body">
            <dl class="row mb-3">
                <dt class="col-6 col-md-2 text-muted">@lang('Title')</dt>
                <dd class="col-6 col-md-4">{{ $account->title }}</dd>
                <dt class="col-6 col-md-2 text-muted">@lang('Payment Method')</dt>
                <dd class="col-6 col-md-4">{{ optional($account->paymentmethod)->name }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Account Name')</dt>
                <dd class="col-6 col-md-4">{{ $account->account_name ?: '—' }}</dd>
                <dt class="col-6 col-md-2 text-muted">@lang('Account Number')</dt>
                <dd class="col-6 col-md-4">{{ $account->account_number ?: '—' }}</dd>

                <dt class="col-6 col-md-2 text-muted">@lang('Branch')</dt>
                <dd class="col-6 col-md-4">{{ $account->branch ?: '—' }}</dd>
                <dt class="col-6 col-md-2 text-muted">@lang('Opening Balance')</dt>
                <dd class="col-6 col-md-4">{{ number_format($account->opening_balance, 2) }}</dd>
            </dl>

            <div class="table-responsive">
                <table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr>
                            <th>@lang('SL')</th>
                            <th>@lang('Transaction No')</th>
                            <th>@lang('Module')</th>
                            <th>@lang('Module Invoice No')</th>
                            <th>@lang('Pre Balance')</th>
                            <th>@lang('Credit')</th>
                            <th>@lang('Debit')</th>
                            <th>@lang('Post Balance')</th>
                            <th>@lang('Type')</th>
                            <th>@lang('Note')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($account->transactionhistories as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $item->txt_no }}</td>
                                <td class="text-wrap">{{ optional($item->moduletype)->name }}</td>
                                <td>{{ $item->invoice_no }}</td>
                                <td class="num">{{ number_format($item->pre_balance, 2) }}</td>
                                <td class="num text-success">
                                    {{ $item->cdf_type === 'credit' ? number_format($item->amount, 2) : '' }}
                                </td>
                                <td class="num text-danger">
                                    {{ $item->cdf_type === 'debit' ? number_format($item->amount, 2) : '' }}
                                </td>
                                <td class="num">{{ number_format($item->per_balance, 2) }}</td>
                                <td>
                                    <span class="badge bg-{{ $item->cdf_type === 'credit' ? 'success' : 'danger' }}">
                                        {{ ucfirst($item->cdf_type) }}
                                    </span>
                                </td>
                                <td class="text-wrap">{{ $item->note }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted" colspan="100%">@lang('No transactions yet')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    </div>
@endsection
