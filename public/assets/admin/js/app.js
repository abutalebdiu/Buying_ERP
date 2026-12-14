

$(function () {
    "use strict";


    function proPicURL(input) {
        if (input.files && input.files[0]) {
            console.log(input);
            var reader = new FileReader();
            reader.onload = function (e) {
                var preview = $(input).closest('.image-upload-wrapper').find('.image-upload-preview');
                $(preview).css('background-image', 'url(' + e.target.result + ')');
                $(preview).addClass('has-image');
                $(preview).hide();
                $(preview).fadeIn(650);
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    $(".image-upload-input").on('change', function () {
        proPicURL(this);
    });


    $(".remove-image").on('click', function () {
        $(this).parents(".image-upload-preview").css('background-image', 'none');
        $(this).parents(".image-upload-preview").removeClass('has-image');
        $(this).parents(".image-upload-wrapper").find('input[type=file]').val('');
    });


    $("form").on("change", ".file-upload-field", function () {
        $(this).parent(".file-upload-wrapper").attr("data-text", $(this).val().replace(/.*(\/|\\)/, ''));
    });



    // Tooltops

    $(function () {
        $('[data-bs-toggle="tooltip"]').tooltip();
    })



    $(".nav-toggle-icon").on("click", function () {
        $(".wrapper").toggleClass("toggled")
    })

    $(".mobile-toggle-icon").on("click", function () {
        $(".wrapper").addClass("toggled")
    })

    $(function () {
        for (var e = window.location, o = $(".metismenu li a").filter(function () {
            return this.href == e
        }).addClass("").parent().addClass("mm-active"); o.is("li");) o = o.parent("").addClass("mm-show").parent("").addClass("mm-active")
    })


    $(".toggle-icon").click(function () {
        $(".wrapper").hasClass("toggled") ? ($(".wrapper").removeClass("toggled"), $(".sidebar-wrapper").unbind("hover")) : ($(".wrapper").addClass("toggled"), $(".sidebar-wrapper").hover(function () {
            $(".wrapper").addClass("sidebar-hovered")
        }, function () {
            $(".wrapper").removeClass("sidebar-hovered")
        }))
    })



    $(function () {
        // The employee panel shares this file but has no sidebar.
        if ($.fn.metisMenu) $("#menu").metisMenu()
    })


    $(".search-toggle-icon").on("click", function () {
        $(".top-header .navbar form").addClass("full-searchbar")
    })
    $(".search-close-icon").on("click", function () {
        $(".top-header .navbar form").removeClass("full-searchbar")
    })


    $(".chat-toggle-btn").on("click", function () {
        $(".chat-wrapper").toggleClass("chat-toggled")
    }), $(".chat-toggle-btn-mobile").on("click", function () {
        $(".chat-wrapper").removeClass("chat-toggled")
    }), $(".email-toggle-btn").on("click", function () {
        $(".email-wrapper").toggleClass("email-toggled")
    }), $(".email-toggle-btn-mobile").on("click", function () {
        $(".email-wrapper").removeClass("email-toggled")
    }), $(".compose-mail-btn").on("click", function () {
        $(".compose-mail-popup").show()
    }), $(".compose-mail-close").on("click", function () {
        $(".compose-mail-popup").hide()
    })


    $(document).ready(function () {
        $(window).on("scroll", function () {
            $(this).scrollTop() > 300 ? $(".back-to-top").fadeIn() : $(".back-to-top").fadeOut()
        }), $(".back-to-top").on("click", function () {
            return $("html, body").animate({
                scrollTop: 0
            }, 600), !1
        })
    })


    // switcher

    $("#LightTheme").on("click", function () {
        $("html").attr("class", "light-theme")
    }),

        $("#DarkTheme").on("click", function () {
            $("html").attr("class", "dark-theme")
        }),

        $("#SemiDarkTheme").on("click", function () {
            $("html").attr("class", "semi-dark")
        }),

        $("#MinimalTheme").on("click", function () {
            $("html").attr("class", "minimal-theme")
        })


    $("#headercolor1").on("click", function () {
        $("html").addClass("color-header headercolor1"), $("html").removeClass("headercolor2 headercolor3 headercolor4 headercolor5 headercolor6 headercolor7 headercolor8")
    }), $("#headercolor2").on("click", function () {
        $("html").addClass("color-header headercolor2"), $("html").removeClass("headercolor1 headercolor3 headercolor4 headercolor5 headercolor6 headercolor7 headercolor8")
    }), $("#headercolor3").on("click", function () {
        $("html").addClass("color-header headercolor3"), $("html").removeClass("headercolor1 headercolor2 headercolor4 headercolor5 headercolor6 headercolor7 headercolor8")
    }), $("#headercolor4").on("click", function () {
        $("html").addClass("color-header headercolor4"), $("html").removeClass("headercolor1 headercolor2 headercolor3 headercolor5 headercolor6 headercolor7 headercolor8")
    }), $("#headercolor5").on("click", function () {
        $("html").addClass("color-header headercolor5"), $("html").removeClass("headercolor1 headercolor2 headercolor4 headercolor3 headercolor6 headercolor7 headercolor8")
    }), $("#headercolor6").on("click", function () {
        $("html").addClass("color-header headercolor6"), $("html").removeClass("headercolor1 headercolor2 headercolor4 headercolor5 headercolor3 headercolor7 headercolor8")
    }), $("#headercolor7").on("click", function () {
        $("html").addClass("color-header headercolor7"), $("html").removeClass("headercolor1 headercolor2 headercolor4 headercolor5 headercolor6 headercolor3 headercolor8")
    }), $("#headercolor8").on("click", function () {
        $("html").addClass("color-header headercolor8"), $("html").removeClass("headercolor1 headercolor2 headercolor4 headercolor5 headercolor6 headercolor7 headercolor3")
    })

    if (window.PerfectScrollbar && document.querySelector(".header-notifications-list")) {
        new PerfectScrollbar(".header-notifications-list")
    }


});



/**
 * Stamps each cell with the column heading, which the stacked mobile table
 * layout renders via `[data-label]::before` (see .table-responsive--lg in
 * assets/admin/css/style.css).
 *
 * Rewritten because the original threw whenever a row had more cells than the
 * header — a footer/total row, or any colspan — and that TypeError killed every
 * script defined after it in this file, including getLists().
 */
function applyTableLabels(scope) {
    var root = scope || document;

    Array.from(root.querySelectorAll('table')).forEach(function (table) {
        var headings = Array.from(table.querySelectorAll('thead tr th')).map(function (th) {
            return th.innerText.replace(/\s+/g, ' ').trim();
        });

        if (!headings.length) return;

        Array.from(table.querySelectorAll('tbody tr')).forEach(function (row) {
            var column = 0;

            Array.from(row.children).forEach(function (cell) {
                if (cell.tagName !== 'TD' && cell.tagName !== 'TH') return;

                // Only label cells that line up with a real heading; a colspan
                // cell (the "no data" row, a totals row) gets skipped rather
                // than throwing.
                if (!cell.getAttribute('data-label') && headings[column]) {
                    cell.setAttribute('data-label', headings[column]);
                }

                var span = parseInt(cell.getAttribute('colspan') || '1', 10);
                column += isNaN(span) ? 1 : span;
            });
        });
    });
}

applyTableLabels();

// Rows loaded over ajax arrive after the pass above, so re-label them.
$(document).on('ajaxTable:loaded', '[data-ajax-table]', function () {
    applyTableLabels(this);
});


$('.navbar-search-field').on('input', function () {
    var search = $(this).val().toLowerCase();
    var search_result_pane = $('.search-list');
    $(search_result_pane).html('');
    if (search.length == 0) {
        $('.search-list').addClass('d-none');
        return;
    }
    $('.search-list').removeClass('d-none');

    // search
    var match = $('.sidebar__menu-main li a').filter(function (idx, elem) {
        return $(elem).text().trim().toLowerCase().indexOf(search) >= 0 ? elem : null;
    }).sort();

    // search not found
    if (match.length == 0) {
        $(search_result_pane).append('<li class="text-muted pl-5">No search result found.</li>');
        return;
    }

    // search found
    match.each(function (idx, elem) {
        var parent = $(elem).parents('.sidebar--menu.sidebar--dropdown').find('.menu-title').first().text();
        if (!parent) {
            parent = `Main Menu`
        }
        parent = `<small class="d-block">${parent}</small>`
        var item_url = $(elem).attr('href') || $(elem).data('default-url');
        var item_text = $(elem).text().replace(/(\d+)/g, '').trim();
        $(search_result_pane).append(`
        <li>
          ${parent}
          <a href="${item_url}" class="fw-bold text-color--3 d-block">${item_text}</a>
        </li>
      `);
    });


    var len = 0;
    var clickLink = 0;
    var search = null;
    var process = false;
    $('.navbar-search-field').on('keydown', function (e) {
        var length = $('.search-list li').length;

        if (search != $(this).val() && process) {
            len = 0;
            clickLink = 0;
            $(`.search-list li:eq(${len}) a`).focus();
            $(`.navbar-search-field`).focus();
        }
        //Down
        if (e.keyCode == 40 && length) {
            process = true;
            var contra = false;
            if (len < clickLink && clickLink < length) {
                len += 2;
            }
            $(`.search-list li[class="bg-dark"]`).removeClass('bg-dark');
            $(`.search-list li a[class="text-white"]`).removeClass('text-white');
            $(`.search-list li:eq(${len}) a`).focus().addClass('text-white');
            $(`.search-list li:eq(${len})`).addClass('bg-dark');
            $(`.navbar-search-field`).focus();
            clickLink = len;
            if (!$(`.search-list li:eq(${clickLink}) a`).length) {
                $(`.search-list li:eq(${len})`).addClass('text-white');
            }
            len += 1;
            if (length == Math.abs(clickLink)) {
                len = 0;
            }
        }
        //Up
        else if (e.keyCode == 38 && length) {
            process = true;
            if (len > clickLink && len != 0) {
                len -= 2;
            }
            $(`.search-list li[class="bg-dark"]`).removeClass('bg-dark');
            $(`.search-list li a[class="text-white"]`).removeClass('text-white');
            $(`.search-list li:eq(${len}) a`).focus().addClass('text-white');
            $(`.search-list li:eq(${len})`).addClass('bg-dark');
            $(`.navbar-search-field`).focus();
            clickLink = len;
            if (!$(`.search-list li:eq(${clickLink}) a`).length) {
                $(`.search-list li:eq(${len})`).addClass('text-white');
            }
            len -= 1;
            if (length == Math.abs(clickLink)) {
                len = 0;
            }
        }
        //Enter
        else if (e.keyCode == 13) {
            e.preventDefault();
            if ($(`.search-list li:eq(${clickLink}) a`).length && process) {
                $(`.search-list li:eq(${clickLink}) a`)[0].click();
            }
        }
        //Retry
        else if (e.keyCode == 8) {
            len = 0;
            clickLink = 0;
            $(`.search-list li:eq(${len}) a`).focus();
            $(`.navbar-search-field`).focus();
        }
        search = $(this).val();
    });



    $(document).ready(function () {
        $('.red__notify').addClass('animate');
    });

});

// function validateNumber(e) {
//     const pattern = /^[0-9]+$/;
//     return pattern.test(e.key);
// }

function validateNumber(e) {
    const pattern = /^[0-9.]$/;

    // Prevent multiple decimal points
    if (e.key === '.' && e.target.value.includes('.')) {
        return false;
    }

    return pattern.test(e.key);
}




/* ==========================================================================
   Generic AJAX table: server-side search + pagination + per-page + export.

   Two ways to use it:

   1. Zero JS — put the markup in the view (see <x-ajax-table>) and this
      auto-wires the filter form, the per-page select and the pagination links:

          <div data-ajax-table data-url="{{ route('admin.expense.index') }}"
               data-form="#searchForm"></div>

   2. Manual — call getLists() yourself. This signature is kept because
      admin/products/products/view.blade.php already calls it:

          getLists(url, containerId, formId, pageNo)

   Notes:
   - Feedback goes through notify() (iziToast, already bundled) rather than
     adding another toast library.
   - Export buttons (name="pdf" / name="excel") are deliberately NOT ajaxed:
     a file download needs a real form submit, so the submit handler lets
     those through untouched.
   ========================================================================== */

(function ($) {
    "use strict";

    var LOADER_ID = 'ajaxTableLoader';

    function loader(show) {
        var $el = $('#' + LOADER_ID);
        if (!$el.length) {
            $el = $('<div id="' + LOADER_ID + '" class="ajax-table-loader"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>').appendTo('body');
        }
        show ? $el.addClass('is-active') : $el.removeClass('is-active');
    }

    function say(status, message) {
        // notify() comes from partials/notify.blade.php (iziToast).
        if (typeof window.notify === 'function') {
            window.notify(status, message);
        }
    }

    /**
     * Load a list into a container over ajax.
     *
     * @param {string} url        endpoint that returns {status, html}
     * @param {string} showID     container id (with or without a leading #)
     * @param {string|null} formID filter form id (with or without a leading #)
     * @param {number|string|null} pageNo page to request
     */
    window.getLists = function (url, showID, formID, pageNo) {
        var $box = $(showID.charAt(0) === '#' ? showID : '#' + showID);
        if (!$box.length) return;

        var params = [];
        if (formID) {
            var sel = formID.charAt(0) === '#' ? formID : '#' + formID;
            var serialized = $(sel).serialize();
            if (serialized) params.push(serialized);
        }
        params.push('page=' + (pageNo || 1));

        var finalUrl = url + (url.indexOf('?') === -1 ? '?' : '&') + params.join('&');

        loader(true);
        $box.attr('aria-busy', 'true');

        $.ajax({
            url: finalUrl,
            type: 'GET',
            dataType: 'json',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function (res) {
                loader(false);
                $box.attr('aria-busy', 'false');

                if (res && res.status === true) {
                    $box.html(res.html);
                    $box.data('current-page', pageNo || 1);
                    $box.trigger('ajaxTable:loaded');
                } else {
                    say('warning', (res && res.message) ? res.message : 'No data found.');
                }
            },
            error: function (xhr) {
                loader(false);
                $box.attr('aria-busy', 'false');

                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    $.each(xhr.responseJSON.errors, function (_, msgs) { say('error', msgs); });
                } else if (xhr.status === 419) {
                    say('error', 'Your session expired. Please reload the page.');
                } else {
                    say('error', 'Could not load the list. Please try again.');
                }
            }
        });
    };

    /* ----------------------------------------------------------------------
       Auto-wiring for [data-ajax-table]
       ---------------------------------------------------------------------- */

    function boxFor(el) { return $(el).closest('[data-ajax-table]'); }

    function reload($box, page) {
        getLists($box.data('url'), $box.attr('id'), $box.data('form') || null, page || 1);
    }

    $(function () {
        $('[data-ajax-table]').each(function (i) {
            var $box = $(this);
            if (!$box.attr('id')) $box.attr('id', 'ajaxTable' + i);
            reload($box, 1);
        });
    });

    // Filter form submit -> reload page 1. Export buttons pass straight through.
    $(document).on('click', '[data-ajax-table-form] [type="submit"]', function () {
        $(this).closest('form').data('submitter', this.name || '');
    });

    $(document).on('submit', '[data-ajax-table-form]', function (e) {
        var submitter = $(this).data('submitter') || '';
        if (submitter === 'pdf' || submitter === 'excel' || submitter === 'print') {
            return; // real submit so the browser downloads the file
        }
        e.preventDefault();
        var $box = $($(this).data('target'));
        if ($box.length) reload($box, 1);
    });

    // Per-page select
    $(document).on('change', '[data-ajax-table-perpage]', function () {
        var $box = $($(this).data('target'));
        if ($box.length) reload($box, 1);
    });

    // Pagination links rendered inside the container
    $(document).on('click', '[data-ajax-table] .pagination a', function (e) {
        e.preventDefault();
        var href = $(this).attr('href') || '';
        var match = href.match(/[?&]page=(\d+)/);
        reload(boxFor(this), match ? match[1] : 1);
    });
})(jQuery);


/*
 * Row menus inside a scrolling table.
 *
 * .table-responsive clips anything that hangs outside it, so a dropdown on a
 * short list (or the last rows of any list) was cut off. Positioning it as
 * "fixed" takes it out of the scroll box. The attribute has to be there before
 * Bootstrap creates the dropdown, hence the capture listener on window, which
 * runs ahead of Bootstrap's own. Delegated, so ajax-loaded tables are covered.
 */
window.addEventListener('click', function (event) {
    var toggle = event.target.closest && event.target.closest('.table-responsive [data-bs-toggle="dropdown"]');

    if (toggle && !toggle.hasAttribute('data-bs-popper-config')) {
        toggle.setAttribute('data-bs-popper-config', '{"strategy":"fixed"}');

        // In a left-hand Action column a right-aligned menu opens over the
        // sidebar; there it should open towards the table instead.
        var cell = toggle.closest('td');
        var menu = toggle.parentElement.querySelector('.dropdown-menu');

        if (cell && cell.cellIndex === 0 && menu) {
            menu.classList.remove('dropdown-menu-end');
        }
    }
}, true);
