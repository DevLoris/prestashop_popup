/**
 * Flaveo Popup - back-office form
 * @author Loris Pinna <https://lorispinna.com>
 *
 * Shows only the targeting fields that apply.
 */
(function () {
    'use strict';

    function $(selector) {
        return document.querySelectorAll(selector);
    }

    function setVisible(nodes, visible) {
        Array.prototype.forEach.call(nodes, function (node) {
            node.style.display = visible ? '' : 'none';
        });
    }

    function refresh() {
        var selected = document.querySelector('input[name="page_mode"]:checked');
        var targeted = selected && selected.value === 'selected';

        setVisible($('.fpp-targeting'), targeted);
        if (targeted) {
            ['product', 'category', 'cms'].forEach(function (type) {
                var box = document.querySelector('input[name="page_types_' + type + '"]');
                setVisible($('.fpp-target-' + type), box && box.checked);
            });
        }

        var trigger = document.querySelector('select[name="trigger_type"]');
        setVisible($('.fpp-trigger-value'), !trigger || trigger.value !== 'exit');
    }

    function init() {
        if (!document.querySelector('input[name="page_mode"]')) {
            return;
        }
        document.addEventListener('change', function (e) {
            var name = e.target && e.target.name;
            if (name === 'page_mode' || name === 'trigger_type' || (name && name.indexOf('page_types_') === 0)) {
                refresh();
            }
        });
        refresh();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
