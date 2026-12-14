/*
 * One click, one request.
 *
 * Almost every form here posts money or changes a record, and almost none of them stopped a second
 * click: a double click on Save posted two deposits (FUN-03 of docs/audit-2026-12-02.md). One
 * delegated handler covers every form, including ones written later.
 *
 * What it does, for a form that posts:
 *   - lets the first submit through and stops any further submit of that form while the first is
 *     on its way (a double click, Enter and a click, a second tab key);
 *   - disables its submit buttons — AFTER the submission has been built, because a disabled button
 *     is left out of what is posted and a form that tells the server which button was pressed would
 *     stop telling it;
 *   - adds a `_once` token, the same for the life of the page, which the server
 *     (App\Http\Middleware\RejectDuplicateSubmission) uses to refuse a repeat the browser let through.
 *
 * What it leaves alone:
 *   - forms that GET (filters, searches, exports that download);
 *   - a submit another handler cancelled — a failed check, or a form sent over ajax — because nothing
 *     was sent, so nothing should stay locked. Handlers on the form itself run before this one;
 *   - forms that open elsewhere (`target`), and any form marked `data-no-submit-guard`.
 *
 * The lock lets go when the browser restores the page from its back/forward cache, and after a
 * while regardless, because a form that answers with a file download never leaves the page and
 * would otherwise keep its button dead for good.
 */
(function (global) {
    'use strict';

    var guard = {
        // How long a form stays locked if the page never changes. Tests shorten it.
        releaseAfter: 15000,
        locked: []
    };

    function isPost(form) {
        return String(form.getAttribute('method') || 'get').toLowerCase() === 'post';
    }

    function opensElsewhere(form) {
        var target = form.getAttribute('target');

        return !!target && target !== '_self';
    }

    function wanted(form) {
        return form && typeof form.getAttribute === 'function'
            && isPost(form)
            && !opensElsewhere(form)
            && form.getAttribute('data-no-submit-guard') === null;
    }

    function newToken() {
        if (global.crypto && typeof global.crypto.randomUUID === 'function') {
            return global.crypto.randomUUID();
        }

        var token = '';
        while (token.length < 32) {
            token += Math.floor(Math.random() * 16).toString(16);
        }

        return token;
    }

    /** The buttons that would submit this form, including ones placed outside it with form="id". */
    function submitButtons(form) {
        var found = Array.prototype.slice.call(form.querySelectorAll('button, input[type="submit"], input[type="image"]'));

        if (form.id && global.document && typeof global.document.querySelectorAll === 'function') {
            found = found.concat(Array.prototype.slice.call(
                global.document.querySelectorAll('[form="' + form.id + '"]')
            ));
        }

        return found.filter(function (button) {
            var type = String(button.type || (button.getAttribute && button.getAttribute('type')) || 'submit').toLowerCase();

            return type === 'submit' || type === 'image';
        });
    }

    function addToken(form) {
        var field = form.__onceField;

        if (!field) {
            field = global.document.createElement('input');
            field.type = 'hidden';
            field.name = '_once';
            field.value = newToken();
            form.__onceField = field;
        }

        if (!field.parentNode) {
            form.appendChild(field);
        }
    }

    function removeToken(form) {
        var field = form.__onceField;

        if (field && field.parentNode) {
            field.parentNode.removeChild(field);
        }
    }

    function lock(form) {
        var state = { buttons: [], timer: null, pending: true };
        form.__submitGuard = state;
        guard.locked.push(form);

        if (typeof form.setAttribute === 'function') {
            form.setAttribute('aria-busy', 'true');
        }

        return state;
    }

    function disable(form) {
        var state = form.__submitGuard;

        if (!state) {
            return;
        }

        state.pending = false;

        submitButtons(form).forEach(function (button) {
            if (!button.disabled) {
                button.disabled = true;
                state.buttons.push(button);
            }
        });

        state.timer = setTimeout(function () { guard.release(form); }, guard.releaseAfter);
    }

    guard.release = function (form) {
        var state = form && form.__submitGuard;

        if (!state) {
            return;
        }

        clearTimeout(state.timer);
        state.buttons.forEach(function (button) { button.disabled = false; });
        form.__submitGuard = null;

        if (typeof form.removeAttribute === 'function') {
            form.removeAttribute('aria-busy');
        }

        guard.locked = guard.locked.filter(function (other) { return other !== form; });
    };

    guard.releaseAll = function () {
        guard.locked.slice().forEach(guard.release);
    };

    guard.onSubmit = function (event) {
        var form = event.target;

        if (!wanted(form)) {
            return;
        }

        // A second submit while the first is still on its way: stop it, whatever it was.
        if (form.__submitGuard) {
            event.preventDefault();

            return;
        }

        // Cancelled by a handler that ran before this one (a failed check, an ajax form).
        if (event.defaultPrevented) {
            return;
        }

        addToken(form);
        lock(form);

        // Handlers bound after this one can still cancel the submit. Look again once they have run,
        // and only then disable anything.
        setTimeout(function () {
            if (event.defaultPrevented) {
                removeToken(form);
                guard.release(form);

                return;
            }

            disable(form);
        }, 0);
    };

    if (global.document && typeof global.document.addEventListener === 'function') {
        global.document.addEventListener('submit', guard.onSubmit, false);
    }

    // Back/forward restores the page exactly as it was left — buttons disabled and all.
    if (typeof global.addEventListener === 'function') {
        global.addEventListener('pageshow', function () { guard.releaseAll(); });
    }

    global.SubmitGuard = guard;
})(typeof window !== 'undefined' ? window : globalThis);
