@extends('admin.layouts.app', ['title' => 'Website Lead'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <tbody>
                                <tr><th>@lang('Received')</th><td>{{ showDateTime($lead->created_at) }}</td></tr>
                                <tr><th>@lang('Type')</th><td>@lang(\App\Models\Website\WebsiteLead::TYPES[$lead->type ?? ''] ?? $lead->type)</td></tr>
                                <tr><th>@lang('Name')</th><td>{{ $lead->name }}</td></tr>
                                <tr><th>@lang('Company')</th><td>{{ $lead->company ?: '—' }}</td></tr>
                                <tr><th>@lang('Phone')</th><td>
                                    @if($lead->phone)
                                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $lead->phone) }}">{{ $lead->phone }}</a>
                                        @if($lead->whatsappNumber())
                                            <a href="https://wa.me/{{ $lead->whatsappNumber() }}" target="_blank" rel="noopener" class="ms-2"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                                        @endif
                                    @else — @endif
                                </td></tr>
                                <tr><th>@lang('Email')</th><td>@if($lead->email)<a href="mailto:{{ $lead->email }}">{{ $lead->email }}</a>@else — @endif</td></tr>
                                <tr><th>@lang('Product')</th><td>
                                    @if($lead->product_id)
                                        <a href="{{ route('products.show', $lead->product_id) }}" target="_blank" rel="noopener">{{ $lead->product_name }}</a>
                                    @else — @endif
                                </td></tr>
                                @if($lead->country)<tr><th>@lang('Country')</th><td>{{ $lead->country }}</td></tr>@endif
                                @if($lead->quantity)<tr><th>@lang('Quantity')</th><td>{{ number_format($lead->quantity) }} @lang('pcs')</td></tr>@endif
                                @if($lead->ship_by)<tr><th>@lang('Ship by')</th><td>{{ $lead->ship_by->format('d M Y') }}</td></tr>@endif
                                @if($lead->target_price !== null)<tr><th>@lang('Target price')</th><td>{{ $lead->target_price }} @lang('per piece')</td></tr>@endif
                                @if($lead->inquiry)
                                    <tr><th>@lang('ERP inquiry')</th><td>
                                        @if(adminCan('admin.inquiry.show'))
                                            <a href="{{ route('admin.inquiry.show', $lead->inquiry->id) }}">{{ $lead->inquiry->code }}</a>
                                        @else {{ $lead->inquiry->code }} @endif
                                    </td></tr>
                                @endif
                                <tr><th>@lang('Subject')</th><td class="text-wrap">{{ $lead->subject }}</td></tr>
                                <tr><th>@lang('Message')</th><td class="text-wrap">{!! nl2br(e($lead->message ?: '—')) !!}</td></tr>
                                <tr><th>@lang('Source')</th><td>{{ $lead->source }}</td></tr>
                                <tr><th>@lang('Referrer')</th><td class="text-wrap text-break">{{ $lead->referrer ?: '—' }}</td></tr>
                                <tr><th>@lang('First page visited')</th><td class="text-wrap text-break">{{ $lead->landing_page ?: '—' }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('admin.websitelead.update', $lead->id) }}" method="POST">
                        @csrf
                        <x-form-field label="Status" name="status" width="mb-3" required>
                            <select name="status" id="status" class="form-control" required>
                                @foreach (\App\Models\Website\WebsiteLead::STATUSES as $status)
                                    <option value="{{ $status }}" @selected(old('status', $lead->status) === $status)>@lang($status)</option>
                                @endforeach
                            </select>
                        </x-form-field>
                        <div class="mb-3">
                            <label class="form-label" for="note">@lang('Follow-up note')</label>
                            <textarea name="note" id="note" class="form-control" rows="6" maxlength="3000">{{ old('note', $lead->note) }}</textarea>
                        </div>
                        @if($lead->handler)
                            <p class="small text-muted">@lang('Last updated by') {{ $lead->handler->name }} — {{ showDateTime($lead->updated_at) }}</p>
                        @endif
                        @if (adminCan('admin.websitelead.update'))
                            <button type="submit" class="btn btn-primary">@lang('Save')</button>
                        @endif
                    </form>
                </div>
            </div>

            @if(! $lead->inquiry_id && adminCan('admin.websitelead.makeinquiry'))
                @php($mode = old('buyer_mode', isset($matchedBuyer) && $matchedBuyer ? 'existing' : 'new'))
                <div class="card mt-3">
                    <div class="card-header"><h6 class="mb-0"><i class="bi bi-arrow-right-circle"></i> @lang('Make ERP Inquiry')</h6></div>
                    <div class="card-body">
                        <p class="small text-muted mb-3">@lang('Makes an inquiry in Costing, with the product, quantity, ship date and message of this lead in its notes. Use a buyer already in the ERP, or add this company as a new buyer.')</p>
                        <form action="{{ route('admin.websitelead.makeinquiry', $lead->id) }}" method="POST" novalidate>
                            @csrf
                            <div class="mb-3 d-flex gap-3">
                                <label class="form-check"><input class="form-check-input" type="radio" name="buyer_mode" value="existing" @checked($mode === 'existing') data-mode> @lang('Buyer already in ERP')</label>
                                <label class="form-check"><input class="form-check-input" type="radio" name="buyer_mode" value="new" @checked($mode === 'new') data-mode> @lang('New buyer')</label>
                            </div>
                            <div data-show="existing" @if($mode !== 'existing') hidden @endif>
                                <x-form-field label="Buyer" name="buyer_id" width="mb-3" required>
                                    <select name="buyer_id" id="buyer_id" class="form-control @error('buyer_id') is-invalid @enderror">
                                        <option value="">@lang('Select one')</option>
                                        @foreach($buyerOptions as $bid => $blabel)
                                            <option value="{{ $bid }}" @selected((string) old('buyer_id', $matchedBuyer) === (string) $bid)>{{ $blabel }}</option>
                                        @endforeach
                                    </select>
                                </x-form-field>
                            </div>
                            <div data-show="new" @if($mode !== 'new') hidden @endif>
                                <x-form-field label="Buyer code" name="code" width="mb-3" required>
                                    <input type="text" name="code" id="code" maxlength="30" class="form-control text-uppercase @error('code') is-invalid @enderror"
                                           value="{{ old('code') }}" placeholder="@lang('e.g. ACME-DE')">
                                </x-form-field>
                                <x-form-field label="Company name" name="company_name" width="mb-3" required>
                                    <input type="text" name="company_name" id="company_name" maxlength="191" class="form-control @error('company_name') is-invalid @enderror"
                                           value="{{ old('company_name', $lead->company) }}">
                                </x-form-field>
                                <x-form-field label="Country" name="country_id" width="mb-3">
                                    <select name="country_id" id="country_id" class="form-control @error('country_id') is-invalid @enderror">
                                        <option value="">@lang('Select one')</option>
                                        @foreach($countryOptions as $cid => $cname)
                                            <option value="{{ $cid }}" @selected((string) old('country_id', $matchedCountry) === (string) $cid)>{{ $cname }}</option>
                                        @endforeach
                                    </select>
                                </x-form-field>
                                <p class="small text-muted">@lang('The contact name, email and phone are taken from the lead. An email or phone already used by another party is left off.')</p>
                            </div>
                            <x-form-field label="Reply to buyer by" name="due_on" width="mb-3">
                                <input type="date" name="due_on" id="due_on" min="{{ now()->toDateString() }}" class="form-control @error('due_on') is-invalid @enderror" value="{{ old('due_on') }}">
                            </x-form-field>
                            <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg"></i> @lang('Make ERP Inquiry')</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <x-confirmation-modal />
    </div>
@endsection

@push('script')
<script>
    document.querySelectorAll('[data-mode]').forEach(function (r) {
        r.addEventListener('change', function () {
            document.querySelectorAll('[data-show]').forEach(function (b) { b.hidden = b.dataset.show !== r.value; });
        });
    });
    var code = document.getElementById('code');
    if (code) code.addEventListener('input', function () { code.value = code.value.toUpperCase(); });
</script>
@endpush

@push('breadcrumb-plugins')
    <x-back route="{{ route('admin.websitelead.index') }}" />
    @if (adminCan('admin.websitelead.destroy'))
        <button type="button" class="btn btn-outline-danger confirmationBtn"
                data-question="@lang('Delete this lead? It cannot be brought back.')"
                data-action="{{ route('admin.websitelead.destroy', $lead->id) }}">
            <i class="las la-trash"></i> @lang('Delete')
        </button>
    @endif
@endpush
