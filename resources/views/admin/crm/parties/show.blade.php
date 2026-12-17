@extends('admin.layouts.app', ['title' => 'Party Details'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        $isBuyer = in_array($party->type, ['buyer', 'customer']);
        $address = $party->address;
        $address = is_string($address) || $address === null ? $address : collect((array) $address)->filter()->implode(', ');
        $date = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d M Y') : null;
        $verifyButton = function ($bank) {
            if ($bank->verified_by || ! adminCan('admin.party.verifybank')) {
                return '';
            }
            return '<form action="' . e(route('admin.party.verifybank', $bank->id)) . '" method="POST" class="d-inline">'
                . csrf_field()
                . '<button type="submit" class="btn btn-sm btn-outline-success" title="' . e(__('Verify')) . '"><i class="bi bi-patch-check"></i></button></form> ';
        };
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-building"></i></span>
                    <div>
                        <h5 class="erp-title">{{ $party->company_name ?: $party->name }}</h5>
                        <div class="erp-sub">
                            {{ $party->code ?: '#' . $party->id }} ·
                            <span class="badge bg-primary-subtle text-primary-emphasis">@lang($types[$party->type ?? ''] ?? ucfirst((string) $party->type))</span>
                            @if ($party->is_bonded) <span class="badge bg-info-subtle text-info-emphasis">@lang('Bonded')</span> @endif
                            <span class="badge bg-{{ (int) $party->status === 1 ? 'success' : 'secondary' }}">{{ (int) $party->status === 1 ? __('Active') : __('Inactive') }}</span>
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.party.index', ['type' => $party->type]) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Parties')</a>
                    @if (adminCan('admin.party.edit'))
                        <a href="{{ route('admin.party.edit', $party->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4"><dt>@lang('Contact Person')</dt><dd>{{ $party->name ?: '-' }}</dd></div>
                    <div class="col-12 col-md-4"><dt>@lang('Mobile')</dt><dd>{{ $party->mobile ?: '-' }}</dd></div>
                    <div class="col-12 col-md-4"><dt>@lang('Email')</dt><dd>{{ $party->email ?: '-' }}</dd></div>
                    <div class="col-12 col-md-4"><dt>@lang('Country')</dt><dd>{{ optional($party->country)->name ?: '-' }}</dd></div>
                    <div class="col-12 col-md-4"><dt>@lang('Currency')</dt><dd>{{ optional($party->currency)->code ?: '-' }}</dd></div>
                    <div class="col-12 col-md-4"><dt>@lang('Payment Term')</dt><dd>{{ $party->paymentTerm ? $party->paymentTerm->code . ' - ' . $party->paymentTerm->name : '-' }}</dd></div>
                    <div class="col-12 col-md-4"><dt>@lang('Credit Limit')</dt><dd>{{ \App\Lib\ErpFormat::number($party->credit_limit ?? 0, 2, 2) }} {{ optional($party->currency)->code }}</dd></div>
                    <div class="col-12 col-md-4"><dt>@lang('Branch')</dt><dd>{{ $party->branch ? $party->branch->code . ' - ' . $party->branch->name : '-' }}</dd></div>
                    @if ($party->is_bonded)
                        <div class="col-12 col-md-4"><dt>@lang('Bond Licence')</dt><dd>{{ $party->bond_licence_no }} · @lang('expires') {{ $date($party->bond_expires_on) }}</dd></div>
                    @endif
                    <div class="col-12"><dt>@lang('Address')</dt><dd>{{ $address ?: '-' }}</dd></div>
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($party->created_at)->format('d M Y h:i A') }}</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($party->updated_at)->format('d M Y h:i A') }}</span>
            </div>
        </div>

        @if (in_array($party->type, ['buyer', 'factory'], true) && adminCan('admin.party.portal'))
            <div class="card mt-3" id="portal-access">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="erp-icon erp-icon-sm"><i class="bi bi-door-open"></i></span>
                        <h6 class="erp-title mb-0">@lang('Portal Access')</h6>
                        @if ($party->portal_on_at)
                            <span class="badge bg-success">@lang('On')</span>
                        @else
                            <span class="badge bg-secondary">@lang('Off')</span>
                        @endif
                    </div>
                    @if ($party->portal_on_at)
                        <form action="{{ route('admin.party.portal', $party->id) }}" method="POST" onsubmit="return confirm('{{ __('Turn off portal access for this party?') }}')">
                            @csrf <input type="hidden" name="action" value="off">
                            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-door-closed"></i> @lang('Turn Off')</button>
                        </form>
                    @endif
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-2">
                        {{ $party->type === 'buyer'
                            ? __('The buyer sees its own orders, prices, T&A, samples, shipments, CI/PL and commission invoices. Factory names stay hidden unless the setting allows them.')
                            : __('The factory sees its own issued POs with the PO price only, can accept or decline them, report production with photos, send its invoice and see QC results.') }}
                    </p>
                    <dl class="row erp-detail mb-2">
                        <div class="col-12 col-md-4"><dt>@lang('Sign-in page')</dt><dd>{{ route('user.login') }}</dd></div>
                        <div class="col-12 col-md-4"><dt>@lang('User name')</dt><dd>{{ $party->email ?: $party->mobile ?: __('Add an email or mobile first') }}</dd></div>
                        <div class="col-12 col-md-4"><dt>@lang('Last sign-in')</dt><dd>{{ $party->portal_last_login_at ? \Carbon\Carbon::parse($party->portal_last_login_at)->format('d M Y h:i A') : '-' }}</dd></div>
                    </dl>
                    <form action="{{ route('admin.party.portal', $party->id) }}" method="POST" class="row g-2 align-items-end" autocomplete="off">
                        @csrf
                        <input type="hidden" name="action" value="{{ $party->portal_on_at ? 'password' : 'on' }}">
                        <div class="col-12 col-md-4">
                            <label class="form-label small mb-1">@lang($party->portal_on_at ? 'New Password' : 'Password') <span class="text-danger">*</span></label>
                            <input type="password" name="portal_password" required minlength="8" maxlength="100" autocomplete="new-password"
                                   class="form-control form-control-sm @error('portal_password') is-invalid @enderror">
                            @error('portal_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small mb-1">@lang('Confirm Password') <span class="text-danger">*</span></label>
                            <input type="password" name="portal_password_confirmation" required minlength="8" maxlength="100" autocomplete="new-password" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-md-4">
                            <button class="btn btn-primary btn-sm w-100">
                                <i class="bi bi-key"></i> {{ $party->portal_on_at ? __('Change Password') : __('Turn On Portal') }}
                            </button>
                        </div>
                        <div class="col-12 form-text">@lang('At least 8 characters with letters and numbers.')</div>
                    </form>
                </div>
            </div>
        @endif

                @include('admin.partials.erp-related', [
                    'title' => 'Contacts', 'icon' => 'bi bi-person-vcard', 'route' => 'partycontact',
                    'rows' => $related['contacts'], 'addQuery' => ['user_id' => $party->id],
                    'columns' => [
                        'Name' => fn ($r) => $r->name . ($r->is_primary ? ' (' . __('Primary') . ')' : ''),
                        'Designation' => fn ($r) => $r->designation,
                        'Phone' => fn ($r) => $r->phone,
                        'Email' => fn ($r) => $r->email,
                    ],
                ])
                @include('admin.partials.erp-related', [
                    'title' => 'Addresses', 'icon' => 'bi bi-geo-alt', 'route' => 'partyaddress',
                    'rows' => $related['addresses'], 'addQuery' => ['user_id' => $party->id],
                    'columns' => [
                        'Type' => fn ($r) => \Illuminate\Support\Str::headline($r->type),
                        'Address' => fn ($r) => \Illuminate\Support\Str::limit($r->address, 60),
                        'Country' => fn ($r) => optional($r->country)->name,
                        'Port' => fn ($r) => optional($r->port)->code,
                    ],
                ])

        @include('admin.partials.erp-related', [
            'title' => 'Bank Accounts', 'icon' => 'bi bi-bank', 'route' => 'partybankaccount',
            'rows' => $related['banks'], 'addQuery' => ['user_id' => $party->id],
            'columns' => [
                'Bank' => fn ($r) => $r->bank_name . ($r->branch_name ? ', ' . $r->branch_name : ''),
                'Account Name' => fn ($r) => $r->account_name,
                'Account No.' => fn ($r) => $r->account_no,
                'SWIFT' => fn ($r) => $r->swift,
                'Currency' => fn ($r) => optional($r->currency)->code,
                'Verified' => fn ($r) => $r->verified_by ? __('Yes') . ' (' . optional($r->verifiedBy)->name . ')' : __('Not yet'),
            ],
            'rowActions' => $verifyButton,
        ])

        @include('admin.partials.erp-related', [
            'title' => 'Certificates & Licences', 'icon' => 'bi bi-award', 'route' => 'certificate',
            'rows' => $related['certificates'], 'addQuery' => ['holder_type' => $morph, 'holder_id' => $party->id],
            'columns' => [
                'Type' => fn ($r) => config("crud.column_options.certificates.type.{$r->type}", $r->type),
                'Number' => fn ($r) => $r->number,
                'Issued On' => fn ($r) => $date($r->issued_on),
                'Expires On' => fn ($r) => $date($r->expires_on) . ($r->expires_on && \Carbon\Carbon::parse($r->expires_on)->isPast() ? ' (' . __('expired') . ')' : ''),
            ],
        ])

        @if ($isBuyer)
                    @include('admin.partials.erp-related', [
                        'title' => 'Brands', 'icon' => 'bi bi-tags', 'route' => 'buyerbrand',
                        'rows' => $related['brands'], 'addQuery' => ['buyer_id' => $party->id],
                        'columns' => ['Code' => fn ($r) => $r->code, 'Name' => fn ($r) => $r->name],
                    ])
                    @include('admin.partials.erp-related', [
                        'title' => 'Opportunities', 'icon' => 'bi bi-graph-up-arrow', 'route' => 'opportunity',
                        'rows' => $related['opportunities'], 'addQuery' => ['buyer_id' => $party->id],
                        'columns' => [
                            'Title' => fn ($r) => $r->title,
                            'Stage' => fn ($r) => config("crud.column_options.opportunities.stage.{$r->stage}", $r->stage),
                            'Value' => fn ($r) => \App\Lib\ErpFormat::number($r->expected_value ?? 0, 2, 2) . ' ' . optional($r->currency)->code,
                            'Close By' => fn ($r) => $date($r->expected_close),
                        ],
                    ])
        @endif

        @include('admin.partials.erp-related', [
            'title' => 'Communication Log', 'icon' => 'bi bi-chat-left-text', 'route' => 'communication',
            'rows' => $related['communications'], 'addQuery' => ['related_type' => $morph, 'related_id' => $party->id],
            'columns' => [
                'When' => fn ($r) => optional($r->happened_at ? \Carbon\Carbon::parse($r->happened_at) : null)->format('d M Y h:i A'),
                'Type' => fn ($r) => config("crud.column_options.communications.type.{$r->type}", $r->type),
                'Subject' => fn ($r) => $r->subject,
                'Next Action' => fn ($r) => $date($r->next_action_on),
                'By' => fn ($r) => optional($r->owner)->name,
            ],
        ])

        @if ($isBuyer)
            @include('admin.partials.erp-related', [
                'title' => 'Buyer Visits', 'icon' => 'bi bi-airplane', 'route' => 'buyervisit',
                'rows' => $related['visits'], 'addQuery' => ['buyer_id' => $party->id],
                'columns' => [
                    'Code' => fn ($r) => $r->code,
                    'Purpose' => fn ($r) => $r->purpose,
                    'Arrive' => fn ($r) => $date($r->arrive_on),
                    'Leave' => fn ($r) => $date($r->leave_on),
                    'Recoverable' => fn ($r) => $r->recoverable ? __('Yes') : __('No'),
                ],
            ])
        @endif
    </div>
    @include('admin.partials.attachments', ['type' => 'party', 'record' => $party])
@endsection
