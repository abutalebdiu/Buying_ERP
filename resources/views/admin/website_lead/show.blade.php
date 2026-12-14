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
                                <tr><th>@lang('Type')</th><td>@lang(\App\Models\Website\WebsiteLead::TYPES[$lead->type] ?? $lead->type)</td></tr>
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
        </div>
    </div>

    <x-confirmation-modal />
    </div>
@endsection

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
