// Reports page views, header searches and clicks on call, WhatsApp, email and map links.
(function () {
    var script = document.currentScript;
    if (!navigator.sendBeacon) return;

    var send = function (url, fields) {
        var token = document.querySelector('meta[name="csrf-token"]');
        var data = new FormData();
        data.append('_token', token ? token.content : '');
        Object.keys(fields).forEach(function (key) { data.append(key, fields[key]); });
        navigator.sendBeacon(url, data);
    };

    send(script.getAttribute('data-view'), { page: location.pathname.slice(0, 255) });

    // The header search box. Pressing Enter opens the results page, which counts itself.
    var sent = '';
    var reportSearch = function () {
        var input = document.querySelector('[data-search-input]');
        var term = input ? input.value.trim().slice(0, 80) : '';
        if (term.length < 2 || term === sent) return;
        sent = term;
        send(script.getAttribute('data-search'), { term: term });
    };

    // Capture phase: runs before the dialog closes and clears anything.
    document.addEventListener('click', function (e) {
        if (!e.target.closest) return;
        if (e.target.closest('[data-search-results] a, [data-search-close]')) reportSearch();

        var link = e.target.closest('a[href]');
        if (!link) return;

        var href = link.getAttribute('href');
        var type = /^tel:/i.test(href) ? 'call'
            : /^mailto:/i.test(href) ? 'email'
            : /^https?:\/\/(wa\.me|api\.whatsapp\.com)\//i.test(href) ? 'whatsapp'
            : /^https?:\/\/(www\.)?google\.[a-z.]+\/maps\//i.test(href) ? 'map'
            : null;
        if (!type) return;

        if (window.gtag) window.gtag('event', type + '_click');
        if (window.fbq && type !== 'map') window.fbq('track', 'Contact', { method: type });

        send(script.getAttribute('data-url'), { type: type, page: location.pathname.slice(0, 255) });
    }, true);

    document.addEventListener('keydown', function (e) {
        var dialog = document.querySelector('[data-search]');
        if (e.key === 'Escape' && dialog && !dialog.hidden) reportSearch();
    }, true);
})();
