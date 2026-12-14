@extends('employee.layouts.app')

@section('content')
    <form action="{{ route('employee.requisition.store') }}" method="POST" id="quotationForm">
        @csrf

        <div class="card mb-3">
            <div class="card-header">
                <h6 class="mb-0">@lang('New Requisition')</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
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
                                                                <th style="width:60px"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr>
                                <th class="text-end">@lang('Total items')</th>
                                <th id="grandTotalCell">0</th>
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
        <a href="{{ route('employee.requisition.index') }}" class="btn btn-outline-secondary">@lang('Cancel')</a>
    </form>
@endsection

@push('script')
    <script>
        "use strict";

        // Line items are built here and posted as parallel arrays, exactly the
        // shape RequisitionController::store() validates. No server-side cart.
        (function () {
            var searchUrl = "{{ route('employee.requisition.searchProduct') }}";
            var $body = $('#lineItems tbody');
            var added = {};

            function money(value) {
                return (Math.round(value * 100) / 100).toFixed(2);
            }

            function recalculate() {
                var total = 0;

                // Requisitions carry no prices — the footer is just a row count.
                total = $body.find('tr').length;

                $('#grandTotalCell').text(total);
                $('#submitBtn').prop('disabled', $body.find('tr').length === 0);
                $('#emptyHint').toggleClass('d-none', $body.find('tr').length > 0);
            }

            function addRow(id, name) {
                if (added[id]) return;
                added[id] = true;

                $body.append(
                    '<tr>' +
                    '<td>' + $('<div>').text(name).html() +
                        '<input type="hidden" name="product_id[]" value="' + id + '">' +
                        '<input type="text" class="form-control form-control-sm mt-1" name="item_note[]" maxlength="500" placeholder="@lang('Item note (optional)')">' +
                        '</td>' +
                    '<td><input type="number" step="any" min="0" class="form-control form-control-sm qty" name="qty[]" value="1"></td>' +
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
                                    addRow(row.id, row.text);
                                    $('#productSearch').val('');
                                    $list.addClass('d-none').empty();
                                })
                                .appendTo($list);
                        });
                    });
                }, 250);
            });

            $body.on('input', '.qty', recalculate);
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
