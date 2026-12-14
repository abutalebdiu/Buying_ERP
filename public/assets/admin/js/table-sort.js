/*
 * Click-to-sort for the ajax lists (UX-01). Vanilla JS, no dependency.
 *
 * The server (App\Lib\ListSort::headers) turns every sortable header into
 *   <th aria-sort="none|ascending|descending"><button class="ts-btn" data-sort-key data-sort-next>...</button></th>
 * and decides, from a whitelist, what `sort` / `dir` mean. This file only answers the click:
 * it puts the choice into the list's filter form (hidden `sort` and `dir` fields, created if the form has none) and
 * submits it the way the Search button does, so the existing ajax loader reloads page 1 with the order kept.
 * Order of clicks on one column: ascending, descending, back to the list's own order.
 * Outside an ajax list it just reloads the page with ?sort=&dir= (and without ?page=).
 */
(function () {
    'use strict';

    function field(form, name) {
        var input = form.querySelector('input[name="' + name + '"]');
        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            form.appendChild(input);
        }
        return input;
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest ? event.target.closest('.ts-btn') : null;
        if (!button) { return; }

        var key  = button.getAttribute('data-sort-key') || '';
        var next = button.getAttribute('data-sort-next') || '';
        var box  = button.closest('[data-ajax-table]');
        var form = box && box.getAttribute('data-form') ? document.querySelector(box.getAttribute('data-form')) : null;

        event.preventDefault();

        if (!form) {
            var url = new URL(window.location.href);
            url.searchParams.delete('page');
            if (next) {
                url.searchParams.set('sort', key);
                url.searchParams.set('dir', next);
            } else {
                url.searchParams.delete('sort');
                url.searchParams.delete('dir');
            }
            window.location.href = url.toString();
            return;
        }

        field(form, 'sort').value = next ? key : '';
        field(form, 'dir').value  = next;

        // Click the plain Search button: the ajax handler treats a named submitter (pdf / excel) as a file download.
        var submit = form.querySelector('[type="submit"]:not([name])');
        if (submit) {
            submit.click();
        } else if (form.requestSubmit) {
            form.requestSubmit();
        } else {
            form.submit();
        }
    });
})();
