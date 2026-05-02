/* global jQuery, ccmAdmin, wp */
(function ($) {
    'use strict';

    var cmEditor = null; // CodeMirror instance

    /* ════════════════════════════════════════════
       CODE MIRROR
       ════════════════════════════════════════════ */
    function initCodeMirror() {
        var $ta = $('#ccm-css');
        if (!$ta.length || typeof wp === 'undefined' || !wp.codeEditor) return;
        var instance = wp.codeEditor.initialize('ccm-css', {
            codemirror: {
                mode: 'css', lineNumbers: true, lineWrapping: true,
                matchBrackets: true, autoCloseBrackets: true,
                extraKeys: { 'Ctrl-Space': 'autocomplete' },
            }
        });
        if (instance && instance.codemirror) {
            cmEditor = instance.codemirror;
            cmEditor.on('change', debounce(updateOutputPreview, 400));
        }
    }

    /* ════════════════════════════════════════════
       SCOPE SWITCHER
       ════════════════════════════════════════════ */
    $(document).on('change', '.js-ccm-scope', function () {
        var val = $(this).val();

        // Update active class on radio options
        $('.ccm-radio-option').each(function () {
            var isActive = $(this).find('.js-ccm-scope').val() === val;
            $(this).toggleClass('ccm-radio-option--active', isActive);
        });

        // Show/hide page selector
        var $pageSelector = $('#ccm-page-selector');
        $pageSelector.toggleClass('ccm-hidden', val === 'all');

        // Show/hide section panel
        var $sectionPanel = $('#ccm-section-panel');
        $sectionPanel.toggleClass('ccm-hidden', val !== 'section');

        updateOutputPreview();
    });

    /* ════════════════════════════════════════════
       PAGE SEARCH FILTER
       ════════════════════════════════════════════ */
    $('#ccm-page-search').on('input', function () {
        var term = $(this).val().toLowerCase().trim();
        $('#ccm-page-list .ccm-page-list__item').each(function () {
            var match = !term || ($(this).data('title') || '').indexOf(term) !== -1;
            $(this).toggleClass('ccm-page-list__item--hidden', !match);
        });
    });

    /* ════════════════════════════════════════════
       ENABLED LABEL SYNC
       ════════════════════════════════════════════ */
    $('#ccm-enabled').on('change', function () {
        $('#ccm-enabled-label').text($(this).is(':checked') ? ccmAdmin.i18n.enabled : ccmAdmin.i18n.disabled);
    });

    /* ════════════════════════════════════════════
       LIST PAGE: TOGGLE ENABLE/DISABLE (AJAX)
       ════════════════════════════════════════════ */
    $(document).on('change', '.js-ccm-toggle', function () {
        var $cb     = $(this);
        var id      = $cb.data('id');
        var enabled = $cb.is(':checked') ? 1 : 0;
        var $label  = $cb.closest('.ccm-toggle').find('.ccm-toggle__label');
        var $card   = $cb.closest('.ccm-snippet-card');

        $label.text(enabled ? ccmAdmin.i18n.enabled : ccmAdmin.i18n.disabled);
        $card.toggleClass('ccm-snippet-card--active', !!enabled);
        $card.toggleClass('ccm-snippet-card--inactive', !enabled);

        $.post(ccmAdmin.ajaxUrl, {
            action: 'ccm_toggle_snippet', nonce: ccmAdmin.nonce, id: id, enabled: enabled
        }).fail(function () {
            $cb.prop('checked', !enabled);
            $label.text(enabled ? ccmAdmin.i18n.disabled : ccmAdmin.i18n.enabled);
        });
    });

    /* ════════════════════════════════════════════
       LIST PAGE: DELETE CONFIRM
       ════════════════════════════════════════════ */
    $(document).on('click', '.js-ccm-delete', function (e) {
        if (!window.confirm(ccmAdmin.i18n.confirm_delete)) e.preventDefault();
    });

    /* ════════════════════════════════════════════
       LIST PAGE: SCOPE FILTER
       ════════════════════════════════════════════ */
    $(document).on('click', '.ccm-filter-btn', function () {
        var filter = $(this).data('filter');
        $('.ccm-filter-btn').removeClass('active');
        $(this).addClass('active');
        $('#ccm-snippets-grid .ccm-snippet-card').each(function () {
            var scope  = $(this).data('scope');
            var show   = filter === 'all' || scope === filter;
            $(this).toggle(show);
        });
    });

    /* ════════════════════════════════════════════
       SECTION PANEL: SELECTOR INPUT → PREVIEW
       ════════════════════════════════════════════ */
    $('#ccm-section-selector').on('input', debounce(updateOutputPreview, 300));
    $('#ccm-wrap-output').on('change', updateOutputPreview);

    function updateOutputPreview() {
        var $preview  = $('#ccm-output-preview__code');
        var $panel    = $('#ccm-section-panel');
        if (!$preview.length) return;

        var scope    = $('input[name="scope"]:checked').val();
        var selector = $('#ccm-section-selector').val().trim();
        var wrap     = $('#ccm-wrap-output').is(':checked');
        var css      = cmEditor ? cmEditor.getValue() : $('#ccm-css').val();

        if (scope !== 'section') {
            $preview.text('/* Scope is not set to Section — CSS will be output globally */');
            return;
        }
        if (!selector) {
            $preview.text('/* Enter a CSS selector above to see a preview */');
            return;
        }
        if (!css.trim()) {
            $preview.text('/* Add CSS in the editor to see a preview */');
            return;
        }

        if (!wrap) {
            $preview.text('/* No auto-wrap — CSS output as-is:\n\n' + css.trim().substring(0, 300) + (css.length > 300 ? '\n…' : '') + ' */');
            return;
        }

        // Simulate wrapping: prefix each rule
        var lines    = css.trim().split('\n');
        var wrapped  = selector + ' {\n  /* your rules wrapped here */\n}';
        $preview.text('/* Auto-wrapped with selector: ' + selector + ' */\n\n' + selector + ' {\n' +
            lines.map(function (l) { return '    ' + l; }).join('\n').substring(0, 400) +
            '\n}');
    }

    /* ════════════════════════════════════════════
       SECTION PANEL: PAGE SCANNER
       ════════════════════════════════════════════ */
    var scannedData = { ids: [], classes: [] };

    $('#ccm-scan-btn').on('click', function () {
        // Find which page is checked
        var checkedPageId = $('#ccm-page-list input[type="checkbox"]:checked').first().val();
        if (!checkedPageId) {
            alert(ccmAdmin.i18n.select_page);
            return;
        }

        var $btn  = $(this);
        var $text = $('#ccm-scan-text');
        $btn.prop('disabled', true);
        $text.text(ccmAdmin.i18n.loading);

        $.post(ccmAdmin.ajaxUrl, {
            action  : 'ccm_get_page_sections',
            nonce   : ccmAdmin.nonce,
            page_id : checkedPageId,
        })
        .done(function (res) {
            if (!res.success) {
                alert('Scan failed: ' + (res.data || 'Unknown error'));
                return;
            }
            scannedData = res.data;
            renderSectionResults();
            $('#ccm-section-results').removeClass('ccm-hidden');
        })
        .fail(function () {
            alert('Network error while scanning. Please try again.');
        })
        .always(function () {
            $btn.prop('disabled', false);
            $text.text('Scan Page for Sections');
        });
    });

    function renderSectionResults() {
        var $idsList     = $('#ccm-sr-ids');
        var $classesList = $('#ccm-sr-classes');

        $idsList.empty();
        $classesList.empty();

        if (!scannedData.ids.length && !scannedData.classes.length) {
            $idsList.html('<p class="ccm-sr-empty">' + ccmAdmin.i18n.no_sections + '</p>');
            return;
        }

        scannedData.ids.forEach(function (id) {
            $idsList.append(
                '<div class="ccm-sr-item" data-selector="#' + id + '" data-value="#' + id + '">' +
                '<span class="ccm-sr-item__prefix">#</span>' + escHtml(id) + '</div>'
            );
        });

        scannedData.classes.forEach(function (cls) {
            $classesList.append(
                '<div class="ccm-sr-item" data-selector=".' + cls + '" data-value=".' + cls + '">' +
                '<span class="ccm-sr-item__prefix">.</span>' + escHtml(cls) + '</div>'
            );
        });
    }

    // Tab switching inside section results
    $(document).on('click', '.ccm-sr-tab', function () {
        var tab = $(this).data('tab');
        $('.ccm-sr-tab').removeClass('active');
        $(this).addClass('active');
        $('.ccm-sr-list').addClass('ccm-hidden');
        $('#ccm-sr-' + tab).removeClass('ccm-hidden');
    });

    // Search within results
    $('#ccm-sr-search').on('input', function () {
        var term = $(this).val().toLowerCase();
        $('.ccm-sr-item').each(function () {
            $(this).toggle(!term || $(this).text().toLowerCase().indexOf(term) !== -1);
        });
    });

    // Click item → add to selector field
    $(document).on('click', '.ccm-sr-item', function () {
        var val = $(this).data('value');
        var $sel = $('#ccm-section-selector');
        var current = $sel.val().trim();

        // Toggle: remove if already present, add if not
        var parts   = current ? current.split(',').map(function (s) { return s.trim(); }) : [];
        var idx     = parts.indexOf(val);
        if (idx !== -1) {
            parts.splice(idx, 1);
            $(this).removeClass('selected');
        } else {
            parts.push(val);
            $(this).addClass('selected');
        }
        $sel.val( parts.filter(Boolean).join(', ') );
        updateOutputPreview();

        // Update selected state
        $('.ccm-sr-item').each(function () {
            var v = $(this).data('value');
            $(this).toggleClass('selected', parts.indexOf(v) !== -1);
        });
    });

    // Highlight already-selected items after scan
    function syncSelectedItems() {
        var current = $('#ccm-section-selector').val().trim();
        var parts   = current ? current.split(',').map(function (s) { return s.trim(); }) : [];
        $('.ccm-sr-item').each(function () {
            $(this).toggleClass('selected', parts.indexOf($(this).data('value')) !== -1);
        });
    }
    $(document).on('input', '#ccm-section-selector', syncSelectedItems);

    /* ════════════════════════════════════════════
       UTILITIES
       ════════════════════════════════════════════ */
    function debounce(fn, delay) {
        var t;
        return function () {
            clearTimeout(t);
            t = setTimeout(fn, delay);
        };
    }

    function escHtml(str) {
        return $('<div>').text(str).html();
    }

    /* ── Boot ── */
    $(function () {
        initCodeMirror();
        updateOutputPreview();
    });

}(jQuery));
