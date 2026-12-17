@extends('admin.layouts.app', ['title' => 'Order Terms'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        $confirmed = \App\Support\OrderMerch::isConfirmed($order);
        $v = fn ($f, $d = null) => old($f, $order->{$f} ?? $d);
        $bad = fn ($f) => $errors->has($f) ? ' is-invalid' : '';
        $back = route('admin.ordermerch.show', $order->id);
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <x-form-card :title="__('Order Terms') . ' - ' . ($order->oid ?: '#' . $order->id)" :action="route('admin.ordermerch.update', $order->id)" method="PUT"
                     :back="$back" back-label="Back to order" submit="Save Terms">
            <div class="col-12">
                <div class="erp-sub mb-1">{{ collect([$order->customer?->code, $order->customer?->company_name])->filter()->implode(' - ') }}</div>
                @if ($confirmed)
                    <div class="alert alert-info mb-0"><i class="bi bi-info-circle"></i> @lang('This order is confirmed. Your change is applied at once and kept as a revision, which someone else approves.')</div>
                @endif
            </div>

            <div class="col-12"><h6 class="erp-section">@lang('Business')</h6></div>
            <x-form-field label="Business Model" name="business_model" :required="true" width="col-12 col-md-4">
                <select name="business_model" class="form-select{{ $bad('business_model') }}" required>
                    @foreach (\App\Support\OrderMerch::MODELS as $k => $label)
                        <option value="{{ $k }}" @selected($v('business_model', 'agency') === $k)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Money Path" name="money_path" :required="true" width="col-12 col-md-4" hint="A direct export order always takes the full payment.">
                <select name="money_path" class="form-select{{ $bad('money_path') }}" required>
                    @foreach (\App\Support\OrderMerch::MONEY_PATHS as $k => $label)
                        <option value="{{ $k }}" @selected($v('money_path', 'pass_through') === $k)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Merchandiser" name="merchandiser_id" width="col-12 col-md-4">
                <select name="merchandiser_id" class="form-select{{ $bad('merchandiser_id') }}">
                    <option value="">@lang('Select one')</option>
                    @foreach ($employees as $e)
                        <option value="{{ $e->id }}" @selected((string) $v('merchandiser_id') === (string) $e->id)>{{ collect([$e->emp_id, $e->name])->filter()->implode(' - ') }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Season" name="season_id" width="col-12 col-md-4">
                <select name="season_id" class="form-select{{ $bad('season_id') }}">
                    <option value="">@lang('Select one')</option>
                    @foreach ($seasons as $s)
                        <option value="{{ $s->id }}" @selected((string) $v('season_id') === (string) $s->id)>{{ collect([$s->code, $s->name])->filter()->implode(' - ') }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Buyer Brand" name="buyer_brand_id" width="col-12 col-md-4" hint="Only this buyer's brands.">
                <select name="buyer_brand_id" class="form-select{{ $bad('buyer_brand_id') }}">
                    <option value="">@lang('Select one')</option>
                    @foreach ($brands as $b)
                        <option value="{{ $b->id }}" @selected((string) $v('buyer_brand_id') === (string) $b->id)>{{ $b->name }}</option>
                    @endforeach
                </select>
            </x-form-field>

            <div class="col-12"><h6 class="erp-section">@lang('Money')</h6></div>
            <x-form-field label="Currency" name="currency_id" :required="true" width="col-12 col-md-4">
                <select name="currency_id" class="form-select{{ $bad('currency_id') }}" required>
                    <option value="">@lang('Select one')</option>
                    @foreach ($currencies as $c)
                        <option value="{{ $c->id }}" data-base="{{ $c->is_base ? 1 : 0 }}" @selected((string) $v('currency_id') === (string) $c->id)>{{ $c->code }} - {{ $c->name }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Exchange Rate (to BDT)" name="exchange_rate" :required="true" width="col-12 col-md-4" hint="1 for the base currency.">
                <input type="number" name="exchange_rate" class="form-control{{ $bad('exchange_rate') }}" value="{{ $v('exchange_rate', 1) + 0 }}" step="0.000001" min="0.000001" max="999999" required>
            </x-form-field>
            <x-form-field label="Payment Term" name="payment_term_id" width="col-12 col-md-4">
                <select name="payment_term_id" class="form-select{{ $bad('payment_term_id') }}">
                    <option value="">@lang('Select one')</option>
                    @foreach ($paymentTerms as $p)
                        <option value="{{ $p->id }}" @selected((string) $v('payment_term_id') === (string) $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </x-form-field>

            <div class="col-12"><h6 class="erp-section">@lang('Shipping')</h6></div>
            <x-form-field label="Loading Port" name="loading_port_id" width="col-12 col-md-6">
                <select name="loading_port_id" class="form-select{{ $bad('loading_port_id') }}">
                    <option value="">@lang('Select one')</option>
                    @foreach ($ports as $p)
                        <option value="{{ $p->id }}" @selected((string) $v('loading_port_id') === (string) $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Destination Port" name="destination_port_id" width="col-12 col-md-6">
                <select name="destination_port_id" class="form-select{{ $bad('destination_port_id') }}">
                    <option value="">@lang('Select one')</option>
                    @foreach ($ports as $p)
                        <option value="{{ $p->id }}" @selected((string) $v('destination_port_id') === (string) $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Incoterm" name="incoterm_id" width="col-12 col-md-4">
                <select name="incoterm_id" class="form-select{{ $bad('incoterm_id') }}">
                    <option value="">@lang('Select one')</option>
                    @foreach ($incoterms as $i)
                        <option value="{{ $i->id }}" @selected((string) $v('incoterm_id') === (string) $i->id)>{{ $i->code }} - {{ $i->name }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Ship Mode" name="ship_mode" width="col-6 col-md-4">
                <select name="ship_mode" class="form-select{{ $bad('ship_mode') }}">
                    <option value="">@lang('Select one')</option>
                    @foreach (\App\Support\OrderMerch::SHIP_MODES as $k => $label)
                        <option value="{{ $k }}" @selected($v('ship_mode') === $k)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Ship Tolerance %" name="tolerance_pct" :required="true" width="col-6 col-md-4" hint="Short or excess shipment the buyer allows, 0 to 20.">
                <input type="number" name="tolerance_pct" class="form-control{{ $bad('tolerance_pct') }}" value="{{ $v('tolerance_pct', 0) + 0 }}" step="0.01" min="0" max="20" required>
            </x-form-field>

            <div class="col-12 commission-block"><h6 class="erp-section">@lang('Commission')</h6>
                <div class="form-text mt-0">@lang('Leave blank to take it from the buyer\'s agreement when the order is confirmed. A line\'s own commission wins over the order\'s.')</div></div>
            <x-form-field label="Commission Agreement" name="commission_agreement_id" width="col-12 col-md-4" class="commission-block">
                <select name="commission_agreement_id" class="form-select{{ $bad('commission_agreement_id') }}">
                    <option value="">@lang('Use the buyer\'s current agreement')</option>
                    @foreach ($agreements as $a)
                        <option value="{{ $a->id }}" @selected((string) $v('commission_agreement_id') === (string) $a->id)>{{ $a->code }} ({{ __(\App\Support\Commission::BASES[$a->basis ?? ''] ?? $a->basis) }} {{ $a->rate + 0 }})</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Commission Basis" name="commission_basis" width="col-12 col-md-4" class="commission-block">
                <select name="commission_basis" class="form-select{{ $bad('commission_basis') }}">
                    <option value="">@lang('From the agreement')</option>
                    @foreach (\App\Support\Commission::BASES as $k => $label)
                        <option value="{{ $k }}" @selected($v('commission_basis') === $k)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Commission Rate" name="commission_rate" width="col-12 col-md-4" class="commission-block" hint="Percent, or an amount in the order currency.">
                <input type="number" name="commission_rate" class="form-control{{ $bad('commission_rate') }}" value="{{ $v('commission_basis') ? $v('commission_rate') + 0 : old('commission_rate') }}" step="0.0001" min="0">
            </x-form-field>

            <x-form-field label="Reason for the change" name="reason" :required="$confirmed" width="col-12" :hint="$confirmed ? 'Kept on the revision.' : null">
                <input type="text" name="reason" class="form-control{{ $bad('reason') }}" value="{{ old('reason') }}" maxlength="191" @if ($confirmed) required @endif>
            </x-form-field>
        </x-form-card>
    </div>
@endsection
@push('script')
    <script>
        (function () {
            const model = document.querySelector('[name=business_model]');
            const path = document.querySelector('[name=money_path]');
            const cur = document.querySelector('[name=currency_id]');
            const rate = document.querySelector('[name=exchange_rate]');
            function sync() {
                const direct = model.value === 'direct';
                document.querySelectorAll('.commission-block').forEach(el => el.classList.toggle('d-none', direct));
                if (direct) {
                    path.value = 'pass_through';
                    document.querySelector('[name=commission_basis]').value = '';
                }
            }
            model.addEventListener('change', sync);
            cur.addEventListener('change', function () {
                if (cur.selectedOptions[0]?.dataset.base === '1') rate.value = 1;
            });
            sync();
        })();
    </script>
@endpush
