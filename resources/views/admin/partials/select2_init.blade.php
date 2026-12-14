{{--
    Searchable dropdowns.

    select2's CSS and JS are ALREADY loaded globally by admin/layouts/master.blade.php
    (lines 27 and 71), so this partial only initialises — it must not pull the
    library in again. Mark a select with class="select2" (or "select2-filter",
    which is the same thing, named so a filter row reads clearly) and it becomes
    searchable.

    width:'100%' is not cosmetic: a select2 built inside a hidden container
    resolves its width to 0 and renders as a sliver when the container is shown.
    The expense create form hides and shows its payment blocks, so every select
    there needs it.
--}}
@push('style')
    <style>
        /* The theme styles the single-select control; the multi-select and the
           dropdown search box are select2 defaults, so line them up with the
           Bootstrap controls next to them. */
        .select2-container { width: 100% !important; }

        .select2-container--default .select2-selection--multiple {
            border: 1px solid #dee2e6;
            border-radius: .375rem;
            min-height: 38px;
            padding: 1px 4px;
        }

        .select2-container--default .select2-search--dropdown .select2-search__field {
            border: 1px solid #dee2e6;
            border-radius: .375rem;
            padding: 4px 6px;
        }
    </style>
@endpush

@push('script')
    <script>
        (function ($) {
            "use strict";

            /**
             * Build (or rebuild) select2 on a set of selects.
             *
             * Safe to call twice: an already-initialised select is destroyed
             * first, which is what makes it usable after options are replaced.
             */
            window.initSelect2 = function (selector) {
                $(selector || '.select2, .select2-filter').each(function () {
                    var $el = $(this);

                    if ($el.data('select2')) {
                        $el.select2('destroy');
                    }

                    $el.select2({
                        width: '100%',
                        placeholder: $el.data('placeholder') || $el.find('option[value=""]').first().text() || '',
                        allowClear: !$el.prop('multiple') && $el.find('option[value=""]').length > 0
                    });
                });
            };

            $(function () {
                window.initSelect2();
            });
        })(jQuery);
    </script>
@endpush
