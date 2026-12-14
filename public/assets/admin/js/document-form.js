/*
 * Quotation / sale order / requisition form.
 *
 * Lines live only in the page until it is saved, so adding or editing one costs
 * no request and two open tabs cannot overwrite each other.
 *
 * The totals mirror App\Lib\DocumentTotals — change both together.
 */
(function ($) {
    "use strict";

    var $form = $('#documentForm');
    if (!$form.length) return;

    var priced = $form.data('priced') === 1;
    // A purchase has no cost column and carries flat discount / AIT / VAT / transport.
    var purchase = $form.data('mode') === 'purchase';
    var $rows = $('#itemRows');
    var nextIndex = 0;
    var nextTerm = 1000;
    var dirty = false;

    function num(value) {
        var n = parseFloat(value);
        return isNaN(n) ? 0 : n;
    }

    // Two decimals, half away from zero, the way PHP's round() does it (SAL-04). PHP pre-rounds to about
    // 15 significant digits, so 169.90 x 5% (8.4949999999999992 in binary) is 8.50 there; adding an
    // EPSILON before rounding was not enough and gave 8.49. The value is cleaned to 15 digits first.
    function round(value) {
        if (!isFinite(value)) return 0;
        var scaled = parseFloat((Math.abs(value) * 100).toPrecision(15));
        var r = Math.round(scaled) / 100;
        return value < 0 ? -r : r;
    }

    function money(value) {
        return round(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    /* ---------------- line items ---------------- */

    function input(type, name, value, extra) {
        return $('<input>').attr($.extend({ type: type, name: name }, extra || {})).val(value);
    }

    function addRow(item) {
        var i = nextIndex++;
        var base = 'items[' + i + ']';
        var returned = num(item.returned);
        var $tr = $('<tr>').attr('data-product', item.product_id);

        $tr.append($('<td class="text-center">').append(
            $('<button type="button" class="btn btn-sm btn-outline-danger item-remove" aria-label="Remove item">')
                .html('<i class="bi bi-trash"></i>')
                .prop('disabled', returned > 0)
        ));

        $tr.append($('<td class="row-no">'));

        var $product = $('<td>').append($('<div class="fw-bold mb-1">').text(item.name));
        $product.append(input('hidden', base + '[product_id]', item.product_id));
        $product.append(input('text', base + '[note]', item.note || '', {
            'class': 'form-control form-control-sm item-note', maxlength: 500,
            placeholder: 'Item note (optional)', 'aria-label': 'Item note'
        }));
        if (returned > 0) {
            $product.append($('<small class="text-warning">').text('Returned: ' + returned));
        }
        $tr.append($product);

        if (priced) {
            if (!purchase) {
                $tr.append($('<td class="text-muted">').text(money(num(item.purchase_price))).attr('data-cost', num(item.purchase_price)));
            }
            $tr.append($('<td>').append(input('number', base + '[price]', item.price, {
                'class': 'form-control item-price', min: 0, step: 'any', required: true, 'aria-label': 'Price'
            })).append($('<small class="text-danger below-cost d-none">').text('Below purchase price')));
        }

        $tr.append($('<td>').append(input('number', base + '[qty]', item.qty, {
            'class': 'form-control item-qty', min: returned || 'any', step: 'any', required: true, 'aria-label': 'Quantity'
        })));

        if (priced) {
            $tr.append($('<td class="text-end item-total">'));
        }

        $rows.append($tr);
        return $tr;
    }

    function recalculate() {
        var subTotal = 0;
        var totalQty = 0;

        $rows.children('tr').each(function (index) {
            var $tr = $(this);
            var qty = num($tr.find('.item-qty').val());

            $tr.find('.row-no').text(index + 1);
            totalQty += qty;

            if (priced) {
                var price = num($tr.find('.item-price').val());
                var amount = round(price * qty);
                var cost = num($tr.find('[data-cost]').attr('data-cost'));

                subTotal += amount;
                $tr.find('.item-total').text(money(amount));
                $tr.find('.below-cost').toggleClass('d-none', !(cost > 0 && price < cost));
            }
        });

        $('#totalQty').text(round(totalQty));
        $('#noItems').toggleClass('d-none', $rows.children('tr').length > 0);

        if (priced) totals(round(subTotal));
    }

    function charge(key, base, grossUp) {
        // The rate is rounded to 2 places first, as DocumentTotals::calculate() does.
        var rate = round(num($('#' + key).val()));
        if ($('#' + key + '_type').val() !== 'Percentage') return rate;
        if (grossUp) return rate < 100 ? round(base * rate / (100 - rate)) : 0;
        return round(base * rate / 100);
    }

    function totals(subTotal) {
        if (purchase) return purchaseTotals(subTotal);

        var discount = charge('discount', subTotal);
        var base = subTotal - discount;
        var ait = charge('ait', base, true);
        var vat = charge('vat', base + ait);

        $('#subTotal').text(money(subTotal));
        $('#discountAmount').text('− ' + money(discount));
        $('#aitAmount').text('+ ' + money(ait));
        $('#vatAmount').text('+ ' + money(vat));
        $('#grandTotal').text(money(base + ait + vat)).toggleClass('text-danger', base < 0);
        $('#discount').toggleClass('is-invalid', discount > subTotal);
        showDue(round(base + ait + vat));

        return { subTotal: subTotal, discount: discount };
    }

    // The customer's earlier balance, and what it becomes with this document.
    var partyDue = null;
    var grandNow = 0;

    function showDue(grand) {
        var $box = $('#dueBox');
        if (!$box.length) return;

        if (grand !== undefined) grandNow = grand;

        var recorded = $box.attr('data-recorded');
        var same = String($box.attr('data-recorded-for')) === String($('#partySelect').val());
        var previous = same && recorded !== '' ? num(recorded) : partyDue;

        // A saved document with nothing recorded has no figure to show.
        if (same && recorded === '') previous = null;

        $('#previousDue').text(previous === null ? '—' : money(previous));
        $('#totalDue').text(previous === null ? '—' : money(previous + grandNow));
    }

    function purchaseTotals(subTotal) {
        var discount = num($('#discount').val());
        var grand = subTotal - discount + num($('#ait').val()) + num($('#vat').val()) + num($('#transport_cost').val());

        $('#subTotal').text(money(subTotal));
        $('#grandTotal').text(money(grand)).toggleClass('text-danger', discount > subTotal);
        $('#discount').toggleClass('is-invalid', discount > subTotal);

        return { subTotal: subTotal, discount: discount };
    }

    (window.documentItems || []).forEach(addRow);

    $('#productSearch').select2({
        width: '100%',
        placeholder: $('#productSearch').data('placeholder'),
        ajax: ajaxSource($('#productSearch').data('url'))
    }).on('select2:select', function (event) {
        var product = event.params.data;
        var $existing = $rows.children('tr[data-product="' + product.id + '"]');

        if ($existing.length) {
            var $qty = $existing.find('.item-qty');
            $qty.val(num($qty.val()) + 1);
        } else {
            $existing = addRow({
                product_id: product.id, name: product.text, note: '', qty: 1,
                price: purchase ? product.purchase_price : product.sale_price, purchase_price: product.purchase_price
            });
        }

        $(this).val(null).trigger('change');
        dirty = true;
        recalculate();
        // select2 hands focus back to itself as it closes; move on afterwards.
        setTimeout(function () { $existing.find('.item-qty').trigger('focus').trigger('select'); }, 0);
    });

    $rows.on('input', '.item-qty, .item-price', recalculate);
    $rows.on('click', '.item-remove', function () {
        $(this).closest('tr').remove();
        dirty = true;
        recalculate();
    });
    $form.on('input change', '#discount, #discount_type, #ait, #ait_type, #vat, #vat_type, #transport_cost', recalculate);

    /* ---------------- customer / employee ---------------- */

    function ajaxSource(url) {
        return {
            url: url,
            dataType: 'json',
            delay: 250,
            cache: true,
            data: function (params) {
                return { search: params.term || '', page: params.page || 1 };
            }
        };
    }

    function partyOption(row) {
        if (row.loading || !row.id) return row.text;

        var detail = [row.contact !== row.text ? row.contact : null, row.mobile].filter(Boolean).join(' · ');
        var $option = $('<div class="party-option">').text(row.text);
        if (detail) $option.append($('<small>').text(detail));
        return $option;
    }

    function showParty(row) {
        partyDue = row && row.due !== undefined ? num(row.due) : null;
        showDue();

        var $info = $('#partyInfo').empty();
        if (!row) return;

        [row.contact !== row.text ? row.contact : null, row.mobile, row.email, row.address]
            .filter(Boolean)
            .forEach(function (line) { $info.append($('<div>').text(line)); });
    }

    var $party = $('#partySelect');
    var initialParty = $party.find('option:selected').data('party');

    $party.select2({
        width: '100%',
        placeholder: $party.data('placeholder'),
        templateResult: partyOption,
        ajax: ajaxSource($party.data('url'))
    }).on('select2:select', function (event) {
        showParty(event.params.data);
        dirty = true;
    });
    showParty(initialParty);

    // Order form's reference box.
    $('.document-select').select2({ width: '100%', allowClear: true, placeholder: function () { return $(this).data('placeholder'); } });

    /* ---------------- terms ---------------- */

    $form.on('click', '.add-term', function () {
        var $button = $(this);
        var html = $('#termTemplate').html()
            .replace(/__field__/g, $button.data('field'))
            .replace(/__i__/g, nextTerm++);
        var $row = $($.trim(html));

        $($button.data('target')).append($row);
        $button.closest('.card').find('.term-empty').addClass('d-none');
        $row.find('input[type=text]').trigger('focus');
        dirty = true;
    });

    $form.on('change', '.term-on', function () {
        $(this).closest('.term-row').toggleClass('term-off', !this.checked);
    });

    // Typing in a term is a clear sign it is wanted.
    $form.on('input', '.term-body', function () {
        $(this).closest('.term-row').removeClass('term-off').find('.term-on').prop('checked', true);
    });

    // Terms are saved in the order the rows appear in the page.
    $form.on('click', '.term-up', function () {
        var $row = $(this).closest('.term-row');
        $row.prev('.term-row').before($row);
        dirty = true;
    });
    $form.on('click', '.term-down', function () {
        var $row = $(this).closest('.term-row');
        $row.next('.term-row').after($row);
        dirty = true;
    });

    /* ---------------- submit ---------------- */

    // Enter in a quantity box must not save the whole document.
    $form.on('keydown', 'input', function (event) {
        if (event.key === 'Enter') event.preventDefault();
    });

    $form.on('input change', function () { dirty = true; });

    function problems() {
        var list = [];

        if (!$party.val()) list.push('Select a ' + String($party.data('label')).toLowerCase() + '.');
        if (!$rows.children('tr').length) list.push('Add at least one product.');

        $rows.children('tr').each(function (index) {
            var $qty = $(this).find('.item-qty');
            var $price = $(this).find('.item-price');

            if (num($qty.val()) <= 0) list.push('Row ' + (index + 1) + ': quantity must be more than 0.');
            else if (num($qty.val()) < num($qty.attr('min'))) list.push('Row ' + (index + 1) + ': quantity is less than what was returned.');
            if (priced && ($price.val() === '' || num($price.val()) < 0)) list.push('Row ' + (index + 1) + ': enter a valid price.');
        });

        if (priced) {
            var subTotal = 0;
            $rows.children('tr').each(function () {
                subTotal += round(num($(this).find('.item-price').val()) * num($(this).find('.item-qty').val()));
            });
            var discount = purchase ? num($('#discount').val()) : charge('discount', round(subTotal));
            if (discount > round(subTotal)) list.push('Discount cannot be more than the sub total.');
        }

        $form.find('.term-row').each(function () {
            if ($(this).find('.term-on').is(':checked') && !$.trim($(this).find('.term-body').val())) {
                list.push('A ticked term has no text.');
                return false;
            }
        });

        return list;
    }

    // novalidate on the form: every message appears together in one place.
    $form.on('submit', function (event) {
        var list = problems();

        if (list.length) {
            event.preventDefault();
            var $box = $('#documentErrors').removeClass('d-none');
            var $ul = $box.find('ul').empty();
            list.forEach(function (message) { $ul.append($('<li>').text(message)); });
            $box[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        dirty = false;
        $('#documentSubmit').prop('disabled', true).text('Saving…');
    });

    // Coming back with the browser's Back button restores the page as it was left.
    $(window).on('pageshow', function () {
        $('#documentSubmit').prop('disabled', false).text('Save');
    });

    window.addEventListener('beforeunload', function (event) {
        if (!dirty) return;
        event.preventDefault();
        event.returnValue = '';
    });

    recalculate();
    // A failed save comes back with unsaved input still on screen.
    dirty = !$('#documentErrors').hasClass('d-none');
})(jQuery);
