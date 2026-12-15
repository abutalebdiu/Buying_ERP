@extends('admin.layouts.app', ['title' => $order->exists ? 'Edit Order' : 'New Order'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        $creating = ! $order->exists;
        $v = fn ($f, $d = null) => old($f, $order->{$f} ?? $d);
        $bad = fn ($f) => $errors->has($f) ? ' is-invalid' : '';
        $num = fn ($x) => $x === null || $x === '' ? '' : rtrim(rtrim(number_format((float) $x, 4, '.', ''), '0'), '.');
        $date = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->toDateString() : '';
        $rows = old('rows') !== null ? array_values((array) old('rows')) : $lines->map(fn ($l) => [
            'id' => $l->id, 'product_id' => $l->product_id, 'style_id' => $l->style_id, 'color_id' => $l->color_id, 'uom_id' => $l->uom_id,
            'qty' => $num($l->qty), 'price' => $num($l->price), 'factory_id' => $l->factory_id, 'factory_price' => (float) $l->factory_price ? $num($l->factory_price) : '',
            'ship_on' => $date($l->ship_on), 'remarks' => $l->remarks,
        ])->all();
        $count = max(count($rows) + 2, 4);
        $back = $creating ? route('admin.ordermerch.index') : route('admin.ordermerch.show', $order->id);
        $action = $creating ? route('admin.ordermerch.store') : route('admin.ordermerch.updateorder', $order->id);
        $styleJson = $styles->map(fn ($s) => ['id' => $s->id, 'buyer' => $s->buyer_id, 'product' => $s->product_id, 'uom' => $s->uom_id])->values();
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-bag-plus"></i></span>
                    <div><h5 class="erp-title">{{ $creating ? __('New Order') : __('Edit Order') . ' · ' . ($order->oid ?: '#' . $order->id) }}</h5>
                        <div class="erp-sub">
                            @if ($from && $from['kind'] === 'offer') @lang('From price offer') {{ $from['name'] }}.
                            @elseif ($from && $from['kind'] === 'copy') @lang('Copy of order') {{ $from['name'] }}: @lang('check the quantities and dates.')
                            @else @lang('The buyer\'s order with its styles, quantities and prices. It is saved as Draft; confirm it on the order page.') @endif
                        </div></div>
                </div>
                <a href="{{ $back }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> {{ $creating ? __('Back to Order Board') : __('Back to order') }}</a>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger py-2">@foreach (collect($errors->all())->unique()->take(8) as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif
                @if ($confirmed)
                    <div class="alert alert-info"><i class="bi bi-info-circle"></i> @lang('This order is confirmed. Your change is applied at once and kept as a revision, which someone else approves.')</div>
                @endif
                <form method="POST" action="{{ $action }}" id="orderEntry" novalidate>
                    @csrf
                    @unless ($creating) @method('PUT') @endunless
                    @if ($from && $from['kind'] === 'offer')<input type="hidden" name="quotation_id" value="{{ $from['id'] }}">@endif
                    @if ($from && $from['kind'] === 'copy')<input type="hidden" name="copy_from" value="{{ $from['id'] }}">@endif

                    <h6 class="erp-section">@lang('Buyer\'s order')</h6>
                    <div class="row g-3 mb-2">
                        <div class="col-12 col-md-4">
                            <label class="form-label">@lang('Buyer') <span class="text-danger">*</span></label>
                            @if ($locked)
                                <input type="hidden" name="customer_id" value="{{ $order->customer_id }}">
                                <input type="text" class="form-control" value="{{ collect([$order->customer?->code, $order->customer?->company_name])->filter()->implode(' - ') }}" disabled>
                                <div class="form-text">@lang('The buyer stays once the order is confirmed or has purchase orders or shipments.')</div>
                            @else
                                <select name="customer_id" id="buyer" class="form-select{{ $bad('customer_id') }}" required>
                                    <option value="">@lang('Select one')</option>
                                    @foreach ($buyers as $b)
                                        <option value="{{ $b->id }}" @selected((string) $v('customer_id') === (string) $b->id)>{{ collect([$b->code, $b->company_name])->filter()->implode(' - ') }}</option>
                                    @endforeach
                                </select>
                                @error('customer_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @endif
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">@lang('Order Date') <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control{{ $bad('date') }}" value="{{ old('date', $date($order->date)) }}" required>
                            @error('date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label">@lang('Buyer PO No')</label>
                            <input type="text" name="po_number" class="form-control{{ $bad('po_number') }}" value="{{ $v('po_number') }}" maxlength="100">
                            @error('po_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label">@lang('PO Date')</label>
                            <input type="date" name="po_date" class="form-control{{ $bad('po_date') }}" value="{{ old('po_date', $date($order->po_date)) }}">
                            @error('po_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    @if ($creating)
                        <h6 class="erp-section">@lang('Terms')</h6>
                        <div class="row g-3 mb-2">
                            <div class="col-12 col-md-3">
                                <label class="form-label">@lang('Business Model') <span class="text-danger">*</span></label>
                                <select name="business_model" class="form-select{{ $bad('business_model') }}" required>
                                    @foreach (\App\Support\OrderMerch::MODELS as $k => $label)
                                        <option value="{{ $k }}" @selected($v('business_model', 'agency') === $k)>{{ __($label) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">@lang('Money Path') <span class="text-danger">*</span></label>
                                <select name="money_path" class="form-select{{ $bad('money_path') }}" required>
                                    @foreach (\App\Support\OrderMerch::MONEY_PATHS as $k => $label)
                                        <option value="{{ $k }}" @selected($v('money_path', 'pass_through') === $k)>{{ __($label) }}</option>
                                    @endforeach
                                </select>
                                @error('money_path')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label">@lang('Currency') <span class="text-danger">*</span></label>
                                <select name="currency_id" class="form-select{{ $bad('currency_id') }}" required>
                                    <option value="">@lang('Select one')</option>
                                    @foreach ($currencies as $c)
                                        <option value="{{ $c->id }}" data-base="{{ $c->is_base ? 1 : 0 }}" @selected((string) $v('currency_id') === (string) $c->id)>{{ $c->code }} - {{ $c->name }}</option>
                                    @endforeach
                                </select>
                                @error('currency_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label">@lang('Exchange Rate (to BDT)') <span class="text-danger">*</span></label>
                                <input type="number" name="exchange_rate" class="form-control{{ $bad('exchange_rate') }}" value="{{ $num($v('exchange_rate', 1)) }}" step="0.000001" min="0.000001" max="999999" required>
                                @error('exchange_rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label">@lang('Incoterm')</label>
                                <select name="incoterm_id" class="form-select{{ $bad('incoterm_id') }}">
                                    <option value="">@lang('Select one')</option>
                                    @foreach ($incoterms as $i)
                                        <option value="{{ $i->id }}" @selected((string) $v('incoterm_id') === (string) $i->id)>{{ $i->code }} - {{ $i->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label">@lang('Payment Term')</label>
                                <select name="payment_term_id" class="form-select{{ $bad('payment_term_id') }}">
                                    <option value="">@lang('Select one')</option>
                                    @foreach ($paymentTerms as $p)
                                        <option value="{{ $p->id }}" @selected((string) $v('payment_term_id') === (string) $p->id)>{{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label">@lang('Ship Tolerance %') <span class="text-danger">*</span></label>
                                <input type="number" name="tolerance_pct" class="form-control{{ $bad('tolerance_pct') }}" value="{{ $num($v('tolerance_pct', 0)) ?: 0 }}" step="0.01" min="0" max="20" required>
                                @error('tolerance_pct')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label">@lang('Season')</label>
                                <select name="season_id" class="form-select{{ $bad('season_id') }}">
                                    <option value="">@lang('Select one')</option>
                                    @foreach ($seasons as $s)
                                        <option value="{{ $s->id }}" @selected((string) $v('season_id') === (string) $s->id)>{{ $s->code }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-2">
                                <label class="form-label">@lang('Merchandiser')</label>
                                <select name="merchandiser_id" class="form-select{{ $bad('merchandiser_id') }}">
                                    <option value="">@lang('Select one')</option>
                                    @foreach ($employees as $e)
                                        <option value="{{ $e->id }}" @selected((string) $v('merchandiser_id') === (string) $e->id)>{{ $e->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-text mb-2">@lang('Ports, ship mode, brand and commission are set with Edit Terms after saving. Commission left blank comes from the buyer\'s agreement when the order is confirmed.')</div>
                    @endif

                    <h6 class="erp-section d-flex align-items-center">@lang('Lines')
                        <button type="button" class="btn btn-outline-primary btn-sm ms-auto" id="addLine"><i class="bi bi-plus-lg"></i> @lang('Add Line')</button></h6>
                    @error('rows')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
                    <div class="table-responsive">
                        <table class="table table-sm align-middle" id="lineTable">
                            <thead class="table-light"><tr>
                                <th style="min-width:130px">@lang('Style')</th><th style="min-width:150px">@lang('Product') <span class="text-danger">*</span></th>
                                <th style="min-width:120px">@lang('Colour')</th><th style="min-width:80px">@lang('Unit')</th>
                                <th style="min-width:100px">@lang('Qty') <span class="text-danger">*</span></th><th style="min-width:100px">@lang('Buyer Price') <span class="text-danger">*</span></th>
                                <th style="min-width:150px">@lang('Factory')</th><th style="min-width:100px">@lang('Factory Price')</th>
                                <th style="min-width:130px">@lang('Ship Date')</th><th style="min-width:140px">@lang('Remarks')</th><th class="text-end">@lang('Value')</th><th></th>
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
                                    <td><select name="rows[{{ $i }}][color_id]" class="form-select form-select-sm color{{ $bad($f('color_id')) }}">
                                            <option value="">-</option>
                                            @foreach ($colors as $c)<option value="{{ $c->id }}" @selected((string) $o('color_id') === (string) $c->id)>{{ $c->name }}</option>@endforeach
                                        </select></td>
                                    <td><select name="rows[{{ $i }}][uom_id]" class="form-select form-select-sm uom{{ $bad($f('uom_id')) }}">
                                            <option value="">-</option>
                                            @foreach ($uoms as $u)<option value="{{ $u->id }}" @selected((string) $o('uom_id') === (string) $u->id)>{{ $u->code }}</option>@endforeach
                                        </select></td>
                                    <td><input type="number" name="rows[{{ $i }}][qty]" value="{{ $o('qty') }}" min="0" step="any" class="form-control form-control-sm text-end qty{{ $bad($f('qty')) }}"></td>
                                    <td><input type="number" name="rows[{{ $i }}][price]" value="{{ $o('price') }}" min="0" step="any" class="form-control form-control-sm text-end price{{ $bad($f('price')) }}"></td>
                                    <td><select name="rows[{{ $i }}][factory_id]" class="form-select form-select-sm{{ $bad($f('factory_id')) }}">
                                            <option value="">-</option>
                                            @foreach ($factories as $fa)<option value="{{ $fa->id }}" @selected((string) $o('factory_id') === (string) $fa->id)>{{ $fa->company_name }}</option>@endforeach
                                        </select></td>
                                    <td><input type="number" name="rows[{{ $i }}][factory_price]" value="{{ $o('factory_price') }}" min="0" step="any" class="form-control form-control-sm text-end{{ $bad($f('factory_price')) }}"></td>
                                    <td><input type="date" name="rows[{{ $i }}][ship_on]" value="{{ $o('ship_on') }}" class="form-control form-control-sm{{ $bad($f('ship_on')) }}"></td>
                                    <td><input type="text" name="rows[{{ $i }}][remarks]" value="{{ $o('remarks') }}" maxlength="500" class="form-control form-control-sm{{ $bad($f('remarks')) }}"></td>
                                    <td class="text-end text-nowrap value">-</td>
                                    <td><button type="button" class="btn btn-sm btn-outline-danger clear-row" title="@lang('Clear this line')"><i class="bi bi-x-lg"></i></button></td>
                                </tr>
                                @foreach (['product_id', 'style_id', 'color_id', 'qty', 'price', 'factory_id', 'factory_price', 'ship_on'] as $k)
                                    @error($f($k))<tr class="table-danger"><td colspan="12" class="small py-1">@lang('Line') {{ $i + 1 }}: {{ $message }}</td></tr>@enderror
                                @endforeach
                            @endfor
                            </tbody>
                            <tfoot><tr class="fw-semibold"><td colspan="4" class="text-end">@lang('Total')</td><td class="text-end" id="totQty">0</td><td></td><td colspan="4"></td><td class="text-end" id="totVal">0.00</td><td></td></tr></tfoot>
                        </table>
                    </div>
                    <div class="form-text mb-3">@lang('Rows left empty are skipped. A cleared line that is already saved is removed, unless purchase orders, shipments or other records use it. Style is needed to confirm the order; pick it and the product and unit fill in.')</div>

                    <div class="row g-3">
                        <div class="col-12 col-md-{{ $confirmed ? 6 : 12 }}">
                            <label class="form-label">@lang('Note')</label>
                            <textarea name="note" rows="2" maxlength="2000" class="form-control{{ $bad('note') }}">{{ $v('note') }}</textarea>
                        </div>
                        @if ($confirmed)
                            <div class="col-12 col-md-6">
                                <label class="form-label">@lang('Reason for the change') <span class="text-danger">*</span></label>
                                <input type="text" name="reason" maxlength="191" class="form-control{{ $bad('reason') }}" value="{{ old('reason') }}" required>
                                @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endif
                    </div>
                    <div class="mt-3"><button class="btn btn-primary"><i class="bi bi-check2"></i> {{ $creating ? __('Save Order') : __('Save Changes') }}</button></div>
                </form>
            </div>
        </div>
    </div>
@endsection
@push('script')
    <script>
        (function () {
            const styles = @json($styleJson);
            const styleColors = @json($styleColors);
            const form = document.getElementById('orderEntry');
            const body = document.querySelector('#lineTable tbody');
            const buyer = document.getElementById('buyer');
            const lockedBuyer = form.querySelector('input[type=hidden][name=customer_id]');
            const buyerId = () => (buyer ? buyer.value : (lockedBuyer ? lockedBuyer.value : ''));
            const fmt = n => n.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});

            function filterStyles(sel) {
                const b = buyerId();
                [...sel.options].forEach(o => { if (o.value) o.hidden = !!b && o.dataset.buyer !== b; });
                if (sel.selectedOptions[0]?.hidden) sel.value = '';
            }
            function filterColors(row) {
                const st = row.querySelector('.style').value;
                const allowed = styleColors[st] || [];
                const sel = row.querySelector('.color');
                [...sel.options].forEach(o => { if (o.value) o.hidden = allowed.length > 0 && !allowed.includes(+o.value); });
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
                filterStyles(st); filterColors(row);
                st.addEventListener('change', function () {
                    const s = styles.find(x => String(x.id) === st.value);
                    if (s) {
                        if (s.product) row.querySelector('.product').value = s.product;
                        if (s.uom) row.querySelector('.uom').value = s.uom;
                    }
                    filterColors(row);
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
            body.querySelectorAll('.line-row').forEach(wire);
            buyer?.addEventListener('change', () => body.querySelectorAll('.style').forEach(filterStyles));
            document.getElementById('addLine').addEventListener('click', function () {
                const rows = body.querySelectorAll('.line-row');
                const n = rows.length;
                const copy = rows[rows.length - 1].cloneNode(true);
                copy.querySelectorAll('[name]').forEach(el => { el.name = el.name.replace(/rows\[\d+\]/, 'rows[' + n + ']'); el.value = ''; el.classList.remove('is-invalid'); });
                body.appendChild(copy);
                wire(copy); totals();
            });
            const cur = form.querySelector('[name=currency_id]'), rate = form.querySelector('[name=exchange_rate]');
            cur?.addEventListener('change', () => { if (cur.selectedOptions[0]?.dataset.base === '1') rate.value = 1; });
            const model = form.querySelector('[name=business_model]'), path = form.querySelector('[name=money_path]');
            model?.addEventListener('change', () => { if (model.value === 'direct') path.value = 'pass_through'; });
            totals();
        })();
    </script>
@endpush
