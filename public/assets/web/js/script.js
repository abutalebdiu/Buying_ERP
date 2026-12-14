/* Tetra public site — behaviour for every page (loaded with `defer`).
   GSAP + ScrollTrigger are optional: every effect below degrades to a plain,
   fully visible page if they fail to load or the visitor prefers less motion. */
(function () {
    'use strict';

    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    var hasGsap = typeof window.gsap !== 'undefined' && !reduceMotion;
    if (hasGsap && window.ScrollTrigger) gsap.registerPlugin(ScrollTrigger);

    /* ---------- header: shrink on scroll ---------- */
    var header = document.querySelector('[data-header]');
    if (header) {
        var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 40); };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    /* ---------- header: mobile drawer + dropdowns ---------- */
    var toggle = document.querySelector('.sh-toggle');
    var backdrop = document.createElement('div');
    backdrop.className = 'nav-backdrop';
    document.body.appendChild(backdrop);

    function setMenu(open) {
        if (!header || !toggle) return;
        header.classList.toggle('menu-open', open);
        backdrop.classList.toggle('is-on', open);
        document.body.classList.toggle('menu-locked', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    }
    if (toggle) {
        toggle.addEventListener('click', function () { setMenu(!header.classList.contains('menu-open')); });
        backdrop.addEventListener('click', function () { setMenu(false); });
        window.matchMedia('(min-width: 1025px)').addEventListener('change', function (e) { if (e.matches) setMenu(false); });
    }
    document.querySelectorAll('.sh-dd-toggle').forEach(function (button) {
        button.addEventListener('click', function (event) {
            event.stopPropagation();
            var item = button.closest('.sh-has-dd');
            var open = !item.classList.contains('dd-open');
            document.querySelectorAll('.sh-has-dd.dd-open').forEach(function (other) {
                if (other !== item) {
                    other.classList.remove('dd-open');
                    other.querySelector('.sh-dd-toggle').setAttribute('aria-expanded', 'false');
                }
            });
            item.classList.toggle('dd-open', open);
            button.setAttribute('aria-expanded', String(open));
        });
    });
    document.addEventListener('click', function (event) {
        if (!event.target.closest('.sh-has-dd')) {
            document.querySelectorAll('.sh-has-dd.dd-open').forEach(function (item) {
                item.classList.remove('dd-open');
                item.querySelector('.sh-dd-toggle').setAttribute('aria-expanded', 'false');
            });
        }
    });

    /* ---------- products mega menu: hover/focus switches the pane, chevrons drive the mobile accordion ---------- */
    document.querySelectorAll('[data-mega]').forEach(function (menu) {
        var groups = Array.prototype.slice.call(menu.querySelectorAll('.mega-group'));
        var timer = null;
        var activate = function (group) {
            groups.forEach(function (g) { g.classList.toggle('is-active', g === group); });
        };
        groups.forEach(function (group) {
            var head = group.querySelector('.mega-head');
            // short delay so crossing other rows on the way to the pane does not switch it
            head.addEventListener('mouseenter', function () {
                clearTimeout(timer);
                timer = setTimeout(function () { activate(group); }, 90);
            });
            head.addEventListener('mouseleave', function () { clearTimeout(timer); });
            head.addEventListener('focusin', function () { activate(group); });

            var button = group.querySelector('.mega-expand');
            if (!button) return;
            button.addEventListener('click', function () {
                var open = !group.classList.contains('is-open');
                groups.forEach(function (g) {
                    var b = g.querySelector('.mega-expand');
                    g.classList.toggle('is-open', open && g === group);
                    if (b) b.setAttribute('aria-expanded', String(open && g === group));
                });
            });
        });
    });

    /* ---------- search dialog ---------- */
    var dialog = document.querySelector('[data-search]');
    if (dialog) {
        var input = dialog.querySelector('[data-search-input]');
        var results = dialog.querySelector('[data-search-results]');
        var index = [];
        try { index = JSON.parse(dialog.querySelector('[data-search-index]').textContent) || []; } catch (e) { /* empty index */ }
        var lastFocus = null;
        var active = -1;

        var escapeHtml = function (s) {
            return String(s).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; });
        };
        var highlight = function (text, q) {
            var safe = escapeHtml(text);
            if (!q) return safe;
            var re = new RegExp('(' + q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig');
            return safe.replace(re, '<mark>$1</mark>');
        };
        var render = function () {
            var q = input.value.trim();
            active = -1;
            if (!q) { results.innerHTML = ''; return; }
            var words = q.toLowerCase().split(/\s+/);
            var hits = index.filter(function (item) {
                var hay = (item.t + ' ' + item.c).toLowerCase();
                return words.every(function (w) { return hay.indexOf(w) !== -1; });
            }).slice(0, 8);
            results.innerHTML = hits.length
                ? hits.map(function (item) {
                    return '<li><a href="' + escapeHtml(item.u) + '"><span>' + highlight(item.t, q) + '</span><small>' + escapeHtml(item.c) + '</small></a></li>';
                }).join('')
                : '<li class="search-empty">No product named “' + escapeHtml(q) + '”. Press Enter to search descriptions too.</li>';
        };
        var openSearch = function () {
            lastFocus = document.activeElement;
            setMenu(false);
            dialog.hidden = false;
            document.body.classList.add('menu-locked');
            setTimeout(function () { input.focus(); }, 30);
        };
        var closeSearch = function () {
            dialog.hidden = true;
            document.body.classList.remove('menu-locked');
            if (lastFocus) lastFocus.focus();
        };

        document.querySelectorAll('[data-search-open]').forEach(function (b) { b.addEventListener('click', openSearch); });
        dialog.querySelector('[data-search-close]').addEventListener('click', closeSearch);
        dialog.addEventListener('click', function (e) { if (e.target === dialog) closeSearch(); });
        input.addEventListener('input', render);
        input.addEventListener('keydown', function (e) {
            var links = results.querySelectorAll('a');
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                if (!links.length) return;
                e.preventDefault();
                active = (active + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
                links.forEach(function (l, i) { l.classList.toggle('is-active', i === active); });
            } else if (e.key === 'Enter' && active > -1 && links[active]) {
                e.preventDefault();
                window.location.href = links[active].href;
            }
        });
        document.addEventListener('keydown', function (e) {
            var typing = /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName) || document.activeElement.isContentEditable;
            if (e.key === 'Escape') {
                if (!dialog.hidden) closeSearch();
                setMenu(false);
            } else if ((e.key === '/' && !typing) || (e.key.toLowerCase() === 'k' && (e.ctrlKey || e.metaKey))) {
                e.preventDefault();
                openSearch();
            }
        });
    }

    /* ---------- home hero video ---------- */
    var heroVideo = document.querySelector('.home-hero-video, .hero-video');
    var videoToggle = document.querySelector('.hero-video-toggle, .video-toggle');
    var setVideoState = function (playing) {
        if (!videoToggle) return;
        videoToggle.setAttribute('aria-label', playing ? 'Pause background video' : 'Play background video');
        videoToggle.setAttribute('aria-pressed', String(playing));
        var icon = videoToggle.querySelector('span');
        if (icon) icon.className = playing ? 'pause-icon' : 'play-icon';
    };
    if (heroVideo) {
        // The video is tens of MB: autoplay only on wide screens with no data-saver and no reduced-motion preference.
        var conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
        var slow = !!conn && (conn.saveData || ['slow-2g', '2g', '3g'].indexOf(conn.effectiveType) !== -1);
        if (!reduceMotion && !slow && window.matchMedia('(min-width: 769px)').matches) {
            heroVideo.preload = 'auto';
            var p = heroVideo.play();
            if (p) p.then(function () { setVideoState(true); }).catch(function () { setVideoState(false); });
        }
        if (videoToggle) {
            videoToggle.addEventListener('click', function () {
                if (heroVideo.paused) { heroVideo.play(); setVideoState(true); } else { heroVideo.pause(); setVideoState(false); }
            });
        }
    }

    /* ---------- Three.js host elements on the older inner-page heroes ---------- */
    document.querySelectorAll('.about-hero, .contact-hero, .products-page-hero').forEach(function (hero) {
        if (hero.querySelector('[data-fabric]')) return;
        var layer = document.createElement('div');
        layer.className = 'fabric-layer';
        layer.setAttribute('data-fabric', '');
        layer.setAttribute('aria-hidden', 'true');
        hero.insertBefore(layer, hero.firstChild);
    });

    /* ---------- scroll reveals ---------- */
    var revealTargets = document.querySelectorAll('[data-reveal]');
    if (hasGsap && window.ScrollTrigger) {
        revealTargets.forEach(function (el) {
            var dir = el.getAttribute('data-reveal');
            gsap.from(el, {
                opacity: 0,
                x: dir === 'left' ? -40 : dir === 'right' ? 40 : 0,
                y: dir === 'left' || dir === 'right' ? 0 : 36,
                duration: .9,
                ease: 'power3.out',
                clearProps: 'transform,opacity',
                scrollTrigger: { trigger: el, start: 'top 88%', once: true }
            });
        });
        // subtle parallax on the hero media
        if (heroVideo) {
            gsap.to(heroVideo, { yPercent: 12, ease: 'none', scrollTrigger: { trigger: '.home-hero', start: 'top top', end: 'bottom top', scrub: true } });
        }
    }

    // legacy `.reveal` blocks on the older pages
    var legacy = document.querySelectorAll('.reveal');
    if (legacy.length) {
        if ('IntersectionObserver' in window && !reduceMotion) {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) { entry.target.classList.add('active'); io.unobserve(entry.target); }
                });
            }, { rootMargin: '0px 0px -60px 0px' });
            legacy.forEach(function (el) { io.observe(el); });
        } else {
            legacy.forEach(function (el) { el.classList.add('active'); });
        }
    }

    /* ---------- counters ---------- */
    document.querySelectorAll('[data-count]').forEach(function (el) {
        var target = parseInt(el.getAttribute('data-count'), 10) || 0;
        if (!hasGsap || !window.ScrollTrigger || target < 2) return;
        var state = { v: 0 };
        el.textContent = '0';
        gsap.to(state, {
            v: target, duration: 1.6, ease: 'power2.out',
            scrollTrigger: { trigger: el, start: 'top 92%', once: true },
            onUpdate: function () { el.textContent = Math.round(state.v); }
        });
    });

    /* ---------- tilt on media cards ---------- */
    if (finePointer && !reduceMotion) {
        document.querySelectorAll('[data-tilt]').forEach(function (el) {
            var base = getComputedStyle(el).transform;
            base = base === 'none' ? '' : base;
            el.addEventListener('pointermove', function (e) {
                var r = el.getBoundingClientRect();
                var x = (e.clientX - r.left) / r.width - .5;
                var y = (e.clientY - r.top) / r.height - .5;
                el.style.transform = 'perspective(900px) rotateY(' + (x * 8).toFixed(2) + 'deg) rotateX(' + (-y * 8).toFixed(2) + 'deg) translateY(-4px)';
            });
            el.addEventListener('pointerleave', function () { el.style.transform = base; });
        });
    }

    /* ---------- product image zoom ---------- */
    var viewer = document.querySelector('[data-zoom-viewer]');
    if (viewer) {
        var img = viewer.querySelector('img');
        var trigger = null;
        var close = function () { viewer.hidden = true; document.body.classList.remove('menu-locked'); if (trigger) trigger.focus(); };
        document.querySelectorAll('[data-zoom]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                trigger = btn;
                img.src = btn.getAttribute('data-zoom');
                viewer.hidden = false;
                document.body.classList.add('menu-locked');
                viewer.querySelector('[data-zoom-close]').focus();
            });
        });
        viewer.addEventListener('click', close);
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !viewer.hidden) close(); });
    }

    /* ---------- newsletter ---------- */
    document.querySelectorAll('[data-subscribe]').forEach(function (form) {
        var msg = form.querySelector('.footer-subscribe-msg');
        var button = form.querySelector('button');
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var email = form.email.value.trim();
            msg.className = 'footer-subscribe-msg';
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                msg.textContent = 'Please enter a valid email address.';
                msg.classList.add('is-error');
                return;
            }
            button.disabled = true;
            fetch(form.action, { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: new FormData(form) })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data && data.success) {
                        msg.textContent = data.message;
                        msg.classList.add('is-ok');
                        form.reset();
                    } else {
                        var errors = data && data.error ? Object.values(data.error).flat() : ['Something went wrong.'];
                        msg.textContent = errors[0];
                        msg.classList.add('is-error');
                    }
                })
                .catch(function () { msg.textContent = 'Could not subscribe right now — please try again.'; msg.classList.add('is-error'); })
                .finally(function () { button.disabled = false; });
        });
    });

    /* ---------- back to top ---------- */
    document.querySelectorAll('[data-to-top]').forEach(function (b) {
        b.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' }); });
    });

    /* ---------- events slider (slick, jQuery) ---------- */
    if (window.jQuery && jQuery.fn.slick && jQuery('.movie-slider').length) {
        jQuery('.movie-slider').slick({
            centerMode: true,
            centerPadding: '14vw',
            slidesToShow: 1,
            autoplay: !reduceMotion,
            autoplaySpeed: 4000,
            pauseOnHover: true,
            dots: true,
            arrows: false,
            responsive: [{ breakpoint: 768, settings: { centerMode: false, centerPadding: '0' } }]
        });
    }

    /* ---------- one enquiry, one click (FUN-06) ---------- */
    document.querySelectorAll('form.contact-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var btn = form.querySelector('button[type=submit]');
            if (e.defaultPrevented || !btn) return;
            // disabled after the submission is built, or the button's own value would drop out of it
            setTimeout(function () { btn.disabled = true; }, 0);
        });
        // back/forward restores the page with the button still off
        window.addEventListener('pageshow', function () {
            var btn = form.querySelector('button[type=submit]');
            if (btn) btn.disabled = false;
        });
    });
})();
