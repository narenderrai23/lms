/**
 * select2-init.js — project select2 initialiser.
 *
 * Wires every <select class="select2-ajax" data-url="..."> to a remote (AJAX)
 * data source. The endpoint must return:
 *     { results: [{ id, text }], pagination: { more: bool } }
 *
 * Loaded by the <x-library.select2 /> component, after select2.min.js. Safe to
 * run more than once — already-initialised elements are skipped — and exposed as
 * window.initSelect2Ajax() so dynamically-inserted selects can be re-scanned.
 */
(function ($) {
    'use strict';

    function initSelect2Ajax(context) {
        $('.select2-ajax[data-url]', context || document).each(function () {
            var $el = $(this);

            // Skip elements select2 has already enhanced.
            if ($el.hasClass('select2-hidden-accessible')) {
                return;
            }

            $el.select2({
                theme: 'default',
                width: '100%',
                placeholder: $el.data('placeholder') || '',
                allowClear: !$el.prop('multiple'),
                minimumInputLength: 0,
                ajax: {
                    url: $el.data('url'),
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return { q: params.term, page: params.page || 1 };
                    },
                    processResults: function (data, params) {
                        params.page = params.page || 1;
                        return {
                            results: data.results || [],
                            pagination: { more: data.pagination ? data.pagination.more : false }
                        };
                    },
                    cache: true
                }
            });
        });
    }

    // Expose for manual re-initialisation (e.g. after injecting markup via AJAX).
    window.initSelect2Ajax = initSelect2Ajax;

    $(function () {
        initSelect2Ajax();
    });
})(jQuery);
