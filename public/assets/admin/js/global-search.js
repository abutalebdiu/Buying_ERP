/*
 * Record search in the top bar: after the menu matches, look up order, PO, style, LC, EXP, B/L,
 * invoice and party numbers on the server and list them under the menu matches. Enter opens the
 * full results page.
 */
(function () {
    var input = document.querySelector('.navbar-search-field');
    var list = document.querySelector('.search-list');
    if (!input || !list) return;
    var url = input.dataset.findUrl, timer = null, last = '';
    function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    input.addEventListener('input', function () {
        clearTimeout(timer);
        var q = input.value.trim();
        if (q.length < 2) return;
        timer = setTimeout(function () {
            last = q;
            fetch(url + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (j) {
                    if (!j || input.value.trim() !== last) return;
                    list.querySelectorAll('.text-muted.pl-5').forEach(function (n) { if (j.groups.length) n.remove(); });
                    j.groups.forEach(function (g) {
                        g.rows.forEach(function (r) {
                            var li = document.createElement('li');
                            li.innerHTML = '<small class="d-block">' + esc(g.label) + '</small><a href="' + esc(r.url) + '" class="fw-bold text-color--3 d-block">'
                                + esc(r.title) + (r.extra ? ' <span class="fw-normal text-muted small">' + esc(r.extra) + '</span>' : '') + '</a>';
                            list.appendChild(li);
                        });
                    });
                    list.classList.remove('d-none');
                })
                .catch(function () {});
        }, 250);
    });
    function openPage() {
        if (input.value.trim().length >= 2) window.location = url + '?q=' + encodeURIComponent(input.value.trim());
    }
    // Enter with no row picked by the arrow keys opens the full results page.
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !list.querySelector('li.bg-dark')) { e.preventDefault(); openPage(); }
    });
    input.closest('form').addEventListener('submit', function (e) { e.preventDefault(); openPage(); });
})();
