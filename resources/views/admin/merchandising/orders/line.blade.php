@extends('admin.layouts.app', ['title' => 'Order Line'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        $confirmed = \App\Support\OrderMerch::isConfirmed($order);
        $direct = ($order->business_model ?: 'agency') === 'direct';
        $v = fn ($f) => old($f, $line->{$f});
        $bad = fn ($f) => $errors->has($f) ? ' is-invalid' : '';
        $num = fn ($x) => rtrim(rtrim(number_format((float) $x, 4, '.', ''), '0'), '.');
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <x-form-card :title="__('Order Line') . ' - ' . ($order->oid ?: '#' . $order->id)" :action="route('admin.ordermerch.updateline', $line->id)" method="PUT"
                     :back="route('admin.ordermerch.show', $order->id)" back-label="Back to order" submit="Save Line" size="col-xl-10">
            <div class="col-12">
                <dl class="row erp-detail mb-0">
                    <div class="col-6 col-md-4"><dt>@lang('Product')</dt><dd>{{ $line->product?->name ?? '-' }}</dd></div>
                    <div class="col-6 col-md-4"><dt>@lang('Qty') × @lang('Buyer Price')</dt><dd>{{ $num($line->qty) }} × {{ $num($line->price) }}</dd></div>
                    <div class="col-12 col-md-4"><dt>@lang('Line Value')</dt><dd>{{ number_format((float) $line->qty * (float) $line->price, 2) }}</dd></div>
                </dl>
                <div class="form-text">@lang('Product, quantity and buyer price are changed with Edit Order; here you set what merchandising needs.')</div>
                @if ($confirmed)
                    <div class="alert alert-info mt-2 mb-0"><i class="bi bi-info-circle"></i> @lang('This order is confirmed. Your change is applied at once and kept as a revision, which someone else approves.')</div>
                @endif
            </div>

            <x-form-field label="Style" name="style_id" width="col-12 col-md-4" hint="Only this buyer's styles. Needed to confirm.">
                <select name="style_id" class="form-select{{ $bad('style_id') }}">
                    <option value="">@lang('Select one')</option>
                    @foreach ($styles as $s)
                        <option value="{{ $s->id }}" @selected((string) $v('style_id') === (string) $s->id)>{{ $s->style_no }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Colour" name="color_id" width="col-12 col-md-4" hint="Only the style's colours, when it has any.">
                <select name="color_id" class="form-select{{ $bad('color_id') }}">
                    <option value="">@lang('Select one')</option>
                    @foreach ($colors as $c)
                        <option value="{{ $c->id }}" @selected((string) $v('color_id') === (string) $c->id)>{{ collect([$c->code, $c->name])->filter()->implode(' - ') }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Unit" name="uom_id" width="col-12 col-md-4">
                <select name="uom_id" class="form-select{{ $bad('uom_id') }}">
                    <option value="">@lang('Select one')</option>
                    @foreach ($uoms as $u)
                        <option value="{{ $u->id }}" @selected((string) $v('uom_id') === (string) $u->id)>{{ $u->code }} - {{ $u->name }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Factory" name="factory_id" width="col-12 col-md-4" hint="Needed to confirm.">
                <select name="factory_id" class="form-select{{ $bad('factory_id') }}">
                    <option value="">@lang('Select one')</option>
                    @foreach ($factories as $f)
                        <option value="{{ $f->id }}" @selected((string) $v('factory_id') === (string) $f->id)>{{ collect([$f->code, $f->company_name])->filter()->implode(' - ') }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Factory Price" name="factory_price" :required="true" width="col-12 col-md-4" hint="Per unit, in the order currency.">
                <input type="number" name="factory_price" class="form-control{{ $bad('factory_price') }}" value="{{ old('factory_price', $num($line->factory_price)) }}" step="0.0001" min="0" max="9999999" required>
            </x-form-field>
            <x-form-field label="Ship Date" name="ship_on" width="col-12 col-md-4">
                <input type="date" name="ship_on" class="form-control{{ $bad('ship_on') }}" value="{{ old('ship_on', $line->ship_on ? \Illuminate\Support\Carbon::parse($line->ship_on)->toDateString() : '') }}"
                       @if ($order->date) min="{{ \Illuminate\Support\Carbon::parse($order->date)->toDateString() }}" @endif>
            </x-form-field>

            @unless ($direct)
                <x-form-field label="Commission Basis" name="commission_basis" width="col-12 col-md-4" hint="Blank takes the order's, then the agreement's.">
                    <select name="commission_basis" class="form-select{{ $bad('commission_basis') }}">
                        <option value="">@lang('From the order or agreement')</option>
                        @foreach (\App\Support\Commission::BASES as $k => $label)
                            <option value="{{ $k }}" @selected($v('commission_basis') === $k)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </x-form-field>
                <x-form-field label="Commission Rate" name="commission_rate" width="col-12 col-md-4">
                    <input type="number" name="commission_rate" class="form-control{{ $bad('commission_rate') }}" value="{{ old('commission_rate', $line->commission_basis ? $num($line->commission_rate) : '') }}" step="0.0001" min="0">
                </x-form-field>
            @endunless

            <x-form-field label="Reason for the change" name="reason" :required="$confirmed" width="col-12 {{ $direct ? '' : 'col-md-4' }}">
                <input type="text" name="reason" class="form-control{{ $bad('reason') }}" value="{{ old('reason') }}" maxlength="191" @if ($confirmed) required @endif>
            </x-form-field>
        </x-form-card>
    </div>
@endsection
@push('script')
    <script>
        (function () {
            const styleColors = @json($styleColors);
            const style = document.querySelector('[name=style_id]');
            const colour = document.querySelector('[name=color_id]');
            function filter() {
                const allowed = (styleColors[style.value] || []).map(String);
                [...colour.options].forEach(o => {
                    o.hidden = o.value !== '' && allowed.length > 0 && !allowed.includes(o.value);
                });
                if (colour.selectedOptions[0]?.hidden) colour.value = '';
            }
            style.addEventListener('change', filter);
            filter();
        })();
    </script>
@endpush
