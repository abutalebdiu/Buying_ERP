@extends('employee.layouts.app')

@section('content')
    <form action="{{ route('employee.quotation.store') }}" method="POST" id="quotationForm">
        @csrf

        <div class="card mb-3">
            <div class="card-header">
                <h6 class="mb-0">@lang('New Quotation')</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="customer_id">@lang('Customer') <span class="text-danger">*</span></label>
                        <select id="customer_id" name="customer_id" class="form-control" required>
                            <option value="">@lang('Select customer')</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                                    {{ $customer->company_name ?: $customer->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="date">@lang('Date')</label>
                        <input id="date" type="date" name="date" class="form-control" value="{{ old('date', date('Y-m-d')) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="media">@lang('Reference')</label>
                        <input id="media" type="text" name="media" class="form-control" value="{{ old('media') }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center">
                <h6 class="mb-0 me-auto">@lang('Products')</h6>
                <input type="text" id="productSearch" class="form-control form-control-sm w-auto"
                       placeholder="@lang('Search product to add')" autocomplete="off">
            </div>
            <div class="card-body">
                <div id="searchResults" class="list-group mb-3 d-none"></div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle" id="lineItems">
                        <thead>
                            <tr>
                                <th>@lang('Product')</th>
                                <th style="width:120px">@lang('Qty')</th>
                                <th style="width:150px">@lang('Price')</th>
                                <th style="width:150px">@lang('Amount')</th>
                                <th style="width:60px"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">@lang('Grand Total')</th>
                                <th id="grandTotalCell">0.00</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <p class="text-muted small mb-0" id="emptyHint">@lang('Search above to add products.')</p>

            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <label class="form-label" for="note">@lang('Overall Note')</label>
                <textarea name="note" id="note" class="form-control" rows="3" maxlength="2000">{{ old('note') }}</textarea>
            </div>
        </div>

        <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
            @lang('Submit for Approval')
        </button>
        <a href="{{ route('employee.quotation.index') }}" class="btn btn-outline-secondary">@lang('Cancel')</a>
    </form>
@endsection

@push('script')
    <script>
        "use strict";

        // Line items are built here and posted as parallel arrays, exactly the
        // shape QuotationController::store() validates. No server-side cart.
        (function () {
            var searchUrl = "{{ route('employee.quotation.searchProduct') }}";
            var $body = $('#lineItems tbody');
            var added = {};

            function money(value) {
                return (Math.round(value * 100) / 100).toFixed(2);
            }

            function recalculate() {
                var total = 0;

                $body.find('tr').each(function () {
                    var qty = parseFloat($(this).find('.qty').val()) || 0;
                    var price = parseFloat($(this).find('.price').val()) || 0;
                    var amount = Math.round(price * qty * 100) / 100;
                    $(this).find('.amount-text').text(money(amount));
                    total += amount;
                });

                $('#grandTotalCell').text(money(total));
                $('#submitBtn').prop('disabled', $body.find('tr').length === 0);
                $('#emptyHint').toggleClass('d-none', $body.find('tr').length > 0);
            }

            function addRow(id, name, price) {
                if (added[id]) return;
                added[id] = true;

                $body.append(
                    '<tr>' +
                    '<td>' + $('<div>').text(name).html() +
                        '<input type="hidden" name="product_id[]" value="' + id + '">' +
                        '<input type="text" class="form-control form-control-sm mt-1" name="item_note[]" maxlength="500" placeholder="@lang('Item note (optional)')">' +
                        '</td>' +
                    '<td><input type="number" step="any" min="0" class="form-control form-control-sm qty" name="qty[]" value="1"></td>' +
                    '<td><input type="number" step="any" min="0" class="form-control form-control-sm price" name="price[]" value="' + (Number(price) || 0) + '"></td>' +
                    '<td><span class="amount-text">0.00</span></td>' +
                    '<td><button type="button" class="btn btn-sm btn-outline-danger remove">&times;</button></td>' +
                    '</tr>'
                );
                recalculate();
            }

            var timer = null;
            $('#productSearch').on('input', function () {
                var term = $(this).val();
                clearTimeout(timer);

                if (term.length < 2) {
                    $('#searchResults').addClass('d-none').empty();
                    return;
                }

                timer = setTimeout(function () {
                    $.getJSON(searchUrl, { search: term }, function (rows) {
                        var $list = $('#searchResults').empty().removeClass('d-none');

                        if (!rows.length) {
                            $list.append('<span class="list-group-item text-muted">@lang('No product found')</span>');
                            return;
                        }

                        rows.forEach(function (row) {
                            $('<button type="button" class="list-group-item list-group-item-action">')
                                .text(row.text)
                                .on('click', function () {
                                    addRow(row.id, row.text, row.sale_price);
                                    $('#productSearch').val('');
                                    $list.addClass('d-none').empty();
                                })
                                .appendTo($list);
                        });
                    });
                }, 250);
            });

            $body.on('input', '.qty, .price', recalculate);
            $body.on('click', '.remove', function () {
                var id = $(this).closest('tr').find('input[name="product_id[]"]').val();
                delete added[id];
                $(this).closest('tr').remove();
                recalculate();
            });

            var oldIds = {{ Illuminate\Support\Js::from((array) old('product_id', [])) }};
            if (oldIds.length) {
                var oldQty = {{ Illuminate\Support\Js::from(old('qty', [])) }};
                var oldPrice = {{ Illuminate\Support\Js::from(old('price', [])) }};
                var oldNote = {{ Illuminate\Support\Js::from(old('item_note', [])) }};
                var names = {{ Illuminate\Support\Js::from(\App\Models\Product\Product::whereIn('id', (array) old('product_id', []))->pluck('name', 'id')) }};

                oldIds.forEach(function (id, i) {
                    addRow(id, names[id] || ('#' + id), oldPrice[i]);
                    var $row = $body.find('tr').last();
                    $row.find('.qty').val(oldQty[i]);
                    $row.find('[name="item_note[]"]').val(oldNote[i]);
                });
            }

            recalculate();
        })();
    </script>
@endpush
