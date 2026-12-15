@extends('admin.layouts.app', ['title' => $offer->exists ? 'Edit Price Offer' : 'New Price Offer'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        $creating = ! $offer->exists;
        $v = fn ($f, $d = null) => old($f, $offer->{$f} ?? $d);
        $bad = fn ($f) => $errors->has($f) ? ' is-invalid' : '';
        $num = fn ($x) => $x === null || $x === '' ? '' : rtrim(rtrim(number_format((float) $x, 4, '.', ''), '0'), '.');
        $date = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->toDateString() : '';
        $rows = old('rows') !== null ? array_values((array) old('rows')) : $lines->map(fn ($l) => [
            'id' => $l->id, 'style_id' => $l->style_id, 'product_id' => $l->product_id, 'uom_id' => $l->uom_id, 'qty' => $num($l->qty),
            'price' => $num($l->price), 'factory_price' => (float) $l->factory_price ? $num($l->factory_price) : '',
            'commission_basis' => $l->commission_basis, 'commission_rate' => (float) $l->commission_rate ? $num($l->commission_rate) : '', 'note' => $l->note,
        ])->all();
        $count = max(count($rows) + 2, 4);
        $back = $creating ? route('admin.quotation.index') : route('admin.quotation.show', $offer->id);
        $action = $creating ? route('admin.quotation.store') : route('admin.quotation.update', $offer->id);
        $styleJson = $styles->map(fn ($s) => ['id' => $s->id, 'buyer' => $s->buyer_id, 'product' => $s->product_id, 'uom' => $s->uom_id])->values();
        $bases = \App\Support\Commission::BASES;
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-tags"></i></span>
                    <div><h5 class="erp-title">{{ $creating ? __('New Price Offer') : __('Edit Price Offer') . ' · ' . ($offer->qid ?: '#' . $offer->id) }}</h5>
                        <div class="erp-sub">@lang('The prices you offer the buyer, in the buyer\'s currency. The factory price and commission stay inside the company and are not printed.')</div></div>
                </div>
                <a href="{{ $back }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> @lang('Back')</a>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger py-2">@foreach (collect($errors->all())->unique()->take(8) as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif
                @if ($offer->approval_status === 'Rejected')
                    <div class="alert alert-warning py-2"><i class="bi bi-arrow-return-left"></i> @lang('This offer was sent back.') {{ $offer->media }} @lang('Saving it sends it for approval again.')</div>
                @endif
                <form method="POST" action="{{ $action }}" id="offerForm" novalidate>
                    @csrf
                    @unless ($creating) @method('PUT') @endunless

                    <h6 class="erp-section">@lang('Buyer')</h6>
                    <div class="row g-3 mb-2">
                        <div class="col-12 col-md-4">
                            <label class="form-label">@lang('Buyer') <span class="text-danger">*</span></label>
                            <select name="customer_id" id="buyer" class="form-select{{ $bad('customer_id') }}" required>
                                <option value="">@lang('Select one')</option>
                                @foreach ($buyers as $b)
                                    <option value="{{ $b->id }}" @selected((string) $v('customer_id') === (string) $b->id)>{{ collect([$b->code, $b->company_name ?: $b->name])->filter()->implode(' - ') }}</option>
                                @endforeach
                            </select>
                            @error('customer_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">@lang('Inquiry')</label>
                            <select name="inquiry_id" class="form-select{{ $bad('inquiry_id') }}" id="inquiry">
                                <option value="">-</option>
                                @foreach ($inquiries as $q)<option value="{{ $q->id }}" data-buyer="{{ $q->buyer_id }}" @selected((string) $v('inquiry_id') === (string) $q->id)>{{ $q->code }}</option>@endforeach
                            </select>
                            @error('inquiry_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">@lang('Cost Sheet')</label>
                            <select name="cost_sheet_id" class="form-select{{ $bad('cost_sheet_id') }}">
                                <option value="">-</option>
                                @foreach ($costSheets as $c)<option value="{{ $c->id }}" @selected((string) $v('cost_sheet_id') === (string) $c->id)>{{ $c->code }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">@lang('Offer Date') <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control{{ $bad('date') }}" value="{{ old('date', $date($offer->date)) }}" required>
                            @error('date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">@lang('Valid Until')</label>
                            <input type="date" name="valid_until" class="form-control{{ $bad('valid_until') }}" value="{{ old('valid_until', $date($offer->valid_until)) }}">
                            @error('valid_until')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <h6 class="erp-section">@lang('Terms')</h6>
                    <div class="row g-3 mb-2">
                        <div class="col-12 col-md-3">
                            <label class="form-label">@lang('Business Model') <span class="text-danger">*</span></label>
                            <select name="business_model" id="model" class="form-select{{ $bad('business_model') }}" required>
                                @foreach (\App\Support\OrderMerch::MODELS as $k => $label)
                                    <option value="{{ $k }}" @selected($v('business_model', 'agency') === $k)>{{ __($label) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">@lang('Currency') <span class="text-danger">*</span></label>
                            <select name="currency_id" class="form-select{{ $bad('currency_id') }}" required>
                                <option value="">@lang('Select one')</option>
                                @foreach ($currencies as $c)
                                    <option value="{{ $c->id }}" data-base="{{ $c->is_base ? 1 : 0 }}" @selected((string) $v('currency_id') === (string) $c->id)>{{ $c->code }} - {{ $c->name }}</option>
                                @endforeach
                            </select>
                            @error('currency_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">@lang('Exchange Rate (to BDT)') <span class="text-danger">*</span></label>
                            <input type="number" name="exchange_rate" class="form-control{{ $bad('exchange_rate') }}" value="{{ $num($v('exchange_rate', 1)) }}" step="0.000001" min="0.000001" max="999999" required>
                            @error('exchange_rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">@lang('Incoterm')</label>
                            <select name="incoterm_id" class="form-select{{ $bad('incoterm_id') }}">
                                <option value="">@lang('Select one')</option>
                                @foreach ($incoterms as $i)<option value="{{ $i->id }}" @selected((string) $v('incoterm_id') === (string) $i->id)>{{ $i->code }} - {{ $i->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label">@lang('Payment Term')</label>
                            <select name="payment_term_id" class="form-select{{ $bad('payment_term_id') }}">
                                <option value="">@lang('Select one')</option>
                                @foreach ($paymentTerms as $p)<option value="{{ $p->id }}" @selected((string) $v('payment_term_id') === (string) $p->id)>{{ $p->name }}</option>@endforeach
                            </select>
                        </div>
                    </div>

                    <h6 class="erp-section d-flex align-items-center">@lang('Lines')
                        <button type="button" class="btn btn-outline-primary btn-sm ms-auto" id="addLine"><i class="bi bi-plus-lg"></i> @lang('Add Line')</button></h6>
                    @error('rows')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
                    <div class="table-responsive">
                        <table class="table table-sm align-middle" id="lineTable">
                            <thead class="table-light"><tr>
                                <th style="min-width:130px">@lang('Style')</th><th style="min-width:160px">@lang('Product') <span class="text-danger">*</span></th>
                                <th style="min-width:80px">@lang('Unit')</th><th style="min-width:100px">@lang('Qty') <span class="text-danger">*</span></th>
                                <th style="min-width:110px">@lang('Offer Price') <span class="text-danger">*</span></th><th style="min-width:110px">@lang('Factory Price')</th>
                                <th style="min-width:140px" class="agency-only">@lang('Commission')</th><th style="min-width:90px" class="agency-only">@lang('Rate')</th>
                                <th style="min-width:140px">@lang('Note')</th><th class="text-end">@lang('Value')</th><th></th>
                            </tr></thead>
                            <tbody>
                            @for ($i = 0; $i < $count; $i++)
                                @php $r = $rows[$i] ?? []; $o = fn ($k) => $r[$k] ?? ''; $f = fn ($k) => "rows.$i.$k"; @endphp
                                <tr class="line-row">
                                    <td><input type="hidden" name="rows[{{ $i }}][id]" value="{{ $o('id') }}">
                                        <select name="rows[{{ $i }}][style_id]" class="form-select form-select-sm style{{ $bad($f('style_id')) }}">
                                            <option value="">-</option>
                                            @foreach ($styles as $s)<option value="{{ $s->id }}" data-buyer="{{ $s->buyer_id }}" @selected((string) $o('style_id') === (string) $s->id)>{{ $s->style_no }}</option>@endforeach
                                        </select></td>
                                    <td><select name="rows[{{ $i }}][product_id]" class="form-select form-select-sm product{{ $bad($f('product_id')) }}">
                                            <option value="">@lang('Select one')</option>
                                            @foreach ($products as $p)<option value="{{ $p->id }}" data-uom="{{ $p->uom_id }}" @selected((string) $o('product_id') === (string) $p->id)>{{ collect([$p->code, $p->name])->filter()->implode(' - ') }}</option>@endforeach
                                        </select></td>
                                    <td><select name="rows[{{ $i }}][uom_id]" class="form-select form-select-sm uom{{ $bad($f('uom_id')) }}">
                                            <option value="">-</option>
                                            @foreach ($uoms as $u)<option value="{{ $u->id }}" @selected((string) $o('uom_id') === (string) $u->id)>{{ $u->code }}</option>@endforeach
                                        </select></td>
                                    <td><input type="number" name="rows[{{ $i }}][qty]" value="{{ $o('qty') }}" min="0" step="any" class="form-control form-control-sm text-end qty{{ $bad($f('qty')) }}"></td>
                                    <td><input type="number" name="rows[{{ $i }}][price]" value="{{ $o('price') }}" min="0" step="any" class="form-control form-control-sm text-end price{{ $bad($f('price')) }}"></td>
                                    <td><input type="number" name="rows[{{ $i }}][factory_price]" value="{{ $o('factory_price') }}" min="0" step="any" class="form-control form-control-sm text-end{{ $bad($f('factory_price')) }}"></td>
                                    <td class="agency-only"><select name="rows[{{ $i }}][commission_basis]" class="form-select form-select-sm{{ $bad($f('commission_basis')) }}">
                                            <option value="">-</option>
                                            @foreach ($bases as $k => $label)<option value="{{ $k }}" @selected($o('commission_basis') === $k)>{{ __($label) }}</option>@endforeach
                                        </select></td>
                                    <td class="agency-only"><input type="number" name="rows[{{ $i }}][commission_rate]" value="{{ $o('commission_rate') }}" min="0" step="any" class="form-control form-control-sm text-end{{ $bad($f('commission_rate')) }}"></td>
                                    <td><input type="text" name="rows[{{ $i }}][note]" value="{{ $o('note') }}" maxlength="500" class="form-control form-control-sm{{ $bad($f('note')) }}"></td>
                                    <td class="text-end text-nowrap value">-</td>
                                    <td><button type="button" class="btn btn-sm btn-outline-danger clear-row" title="@lang('Clear this line')"><i class="bi bi-x-lg"></i></button></td>
                                </tr>
                                @foreach (['style_id', 'product_id', 'uom_id', 'qty', 'price', 'factory_price', 'commission_basis', 'commission_rate', 'note'] as $k)
                                    @error($f($k))<tr class="table-danger"><td colspan="11" class="small py-1">@lang('Line') {{ $i + 1 }}: {{ $message }}</td></tr>@enderror
                                @endforeach
                            @endfor
                            </tbody>
                            <tfoot><tr class="fw-semibold"><td colspan="3" class="text-end">@lang('Total')</td><td class="text-end" id="totQty">0</td><td colspan="6"></td><td class="text-end" id="totVal">0.00</td></tr></tfoot>
                        </table>
                    </div>
                    <div class="form-text mb-3">@lang('Rows left empty are skipped. Pick a style and its product and unit fill in. Commission left empty comes from the buyer\'s agreement when the order is confirmed.')</div>

                    <div class="mb-3">
                        <label class="form-label">@lang('Note for the buyer')</label>
                        <textarea name="note" rows="3" maxlength="2000" class="form-control{{ $bad('note') }}" placeholder="@lang('Printed on the offer: delivery, packing, other terms')">{{ $v('note') }}</textarea>
                        @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-primary"><i class="bi bi-check2"></i> {{ $creating ? __('Save Price Offer') : __('Save Changes') }}</button>
                </form>
            </div>
        </div>
    </div>
@endsection
@push('script')
    <script>
        (function () {
            const styles = @json($styleJson);
            const form = document.getElementById('offerForm');
            const body = document.querySelector('#lineTable tbody');
            const buyer = document.getElementById('buyer');
            const fmt = n => n.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});

            function filterByBuyer(sel) {
                const b = buyer.value;
                [...sel.options].forEach(o => { if (o.value && o.dataset.buyer !== undefined) o.hidden = !!b && o.dataset.buyer !== b; });
                if (sel.selectedOptions[0]?.hidden) sel.value = '';
            }
            function totals() {
                let q = 0, t = 0;
                body.querySelectorAll('.line-row').forEach(row => {
                    const qty = parseFloat(row.querySelector('.qty').value) || 0, price = parseFloat(row.querySelector('.price').value) || 0;
                    row.querySelector('.value').textContent = qty && price ? fmt(qty * price) : '-';
                    q += qty; t += qty * price;
                });
                document.getElementById('totQty').textContent = q.toLocaleString();
                document.getElementById('totVal').textContent = fmt(t);
            }
            function wire(row) {
                const st = row.querySelector('.style');
                filterByBuyer(st);
                st.addEventListener('change', function () {
                    const s = styles.find(x => String(x.id) === st.value);
                    if (s) {
                        if (s.product) row.querySelector('.product').value = s.product;
                        if (s.uom) row.querySelector('.uom').value = s.uom;
                    }
                });
                row.querySelector('.product').addEventListener('change', function () {
                    const u = this.selectedOptions[0]?.dataset.uom;
                    if (u && !row.querySelector('.uom').value) row.querySelector('.uom').value = u;
                });
                row.querySelectorAll('.qty,.price').forEach(el => el.addEventListener('input', totals));
                row.querySelector('.clear-row').addEventListener('click', function () {
                    row.querySelectorAll('input:not([type=hidden]),select').forEach(el => el.value = '');
                    row.querySelector('input[type=hidden]').value = '';
                    totals();
                });
            }
            function agency() {
                const on = document.getElementById('model').value === 'agency';
                form.querySelectorAll('.agency-only').forEach(el => el.classList.toggle('d-none', !on));
            }
            body.querySelectorAll('.line-row').forEach(wire);
            buyer.addEventListener('change', () => {
                body.querySelectorAll('.style').forEach(filterByBuyer);
                filterByBuyer(document.getElementById('inquiry'));
            });
            filterByBuyer(document.getElementById('inquiry'));
            document.getElementById('addLine').addEventListener('click', function () {
                const rows = body.querySelectorAll('.line-row');
                const n = rows.length;
                const copy = rows[rows.length - 1].cloneNode(true);
                copy.querySelectorAll('[name]').forEach(el => { el.name = el.name.replace(/rows\[\d+\]/, 'rows[' + n + ']'); el.value = ''; el.classList.remove('is-invalid'); });
                body.appendChild(copy);
                wire(copy); totals();
            });
            const cur = form.querySelector('[name=currency_id]'), rate = form.querySelector('[name=exchange_rate]');
            cur.addEventListener('change', () => { if (cur.selectedOptions[0]?.dataset.base === '1') rate.value = 1; });
            document.getElementById('model').addEventListener('change', agency);
            agency(); totals();
        })();
    </script>
@endpush
