/**
 * Flaveo Popup
 * @author Loris Pinna <https://lorispinna.com>
 *
 * Shows the first eligible popup (device + cookie) once its trigger fires.
 * Dispatches a "flaveo/popup" CustomEvent on document:
 * detail = { id, status: 'open' | 'close' | 'click' }.
 */
(function () {
    'use strict';

    var MOBILE_QUERY = '(max-width: 767px)';
    /** Exit intent does not exist on touch screens: fallback delay */
    var EXIT_FALLBACK_DELAY = 15;

    function isMobile() {
        return window.matchMedia && window.matchMedia(MOBILE_QUERY).matches;
    }

    function hasCookie(name) {
        return document.cookie.split(';').some(function (c) {
            return c.trim().indexOf(name + '=') === 0;
        });
    }

    function setCookie(name, days) {
        var cookie = name + '=closed;path=/;SameSite=Lax';
        if (days > 0) {
            var expire = new Date();
            expire.setTime(expire.getTime() + days * 24 * 3600 * 1000);
            cookie += ';expires=' + expire.toUTCString();
        }
        if (window.location.protocol === 'https:') {
            cookie += ';Secure';
        }
        document.cookie = cookie;
    }

    function notify(popup, status) {
        var detail = { id: popup.id, status: status };
        var event;
        try {
            event = new CustomEvent('flaveo/popup', { detail: detail });
        } catch (e) {
            event = document.createEvent('CustomEvent');
            event.initCustomEvent('flaveo/popup', false, false, detail);
        }
        document.dispatchEvent(event);
    }

    function isEligible(popup) {
        var devices = popup.getAttribute('data-devices');
        if (devices === 'mobile' && !isMobile()) {
            return false;
        }
        if (devices === 'desktop' && isMobile()) {
            return false;
        }

        return !hasCookie(popup.getAttribute('data-cookie'));
    }

    /** Another modal (cart, quick view…) is open: wait before showing ours */
    function otherModalOpen(popup) {
        var open = document.querySelector('dialog[open], .modal.in, .modal.show');

        return open && open !== popup;
    }

    function open(popup) {
        if (popup.open) {
            return;
        }
        if (otherModalOpen(popup)) {
            setTimeout(function () { open(popup); }, 2000);
            return;
        }

        if (typeof popup.showModal === 'function') {
            popup.showModal();
        } else {
            // Very old browsers: CSS fallback (see .flaveo-popup--fallback)
            popup.setAttribute('open', '');
            popup.classList.add('flaveo-popup--fallback');
        }
        document.documentElement.classList.add('flaveo-popup-open');
        notify(popup, 'open');
    }

    function dismiss(popup, status) {
        setCookie(popup.getAttribute('data-cookie'), parseInt(popup.getAttribute('data-cookie-days'), 10) || 0);

        if (popup.open) {
            if (typeof popup.close === 'function') {
                popup.close();
            } else {
                popup.removeAttribute('open');
            }
        }
        document.documentElement.classList.remove('flaveo-popup-open');
        notify(popup, status);
    }

    function bind(popup) {
        var closeButton = popup.querySelector('.flaveo-popup__close');
        if (closeButton) {
            closeButton.addEventListener('click', function () {
                dismiss(popup, 'close');
            });
        }

        // Click on the backdrop (outside the box)
        popup.addEventListener('click', function (e) {
            if (e.target === popup) {
                dismiss(popup, 'close');
            }
        });

        // Escape key (native dialog)
        popup.addEventListener('cancel', function (e) {
            e.preventDefault();
            dismiss(popup, 'close');
        });

        // Following the link counts as an answer: do not show it again
        Array.prototype.forEach.call(popup.querySelectorAll('.flaveo-popup__cta'), function (cta) {
            cta.addEventListener('click', function () {
                setCookie(popup.getAttribute('data-cookie'), parseInt(popup.getAttribute('data-cookie-days'), 10) || 0);
                notify(popup, 'click');
            });
        });
    }

    function onScrollPercent(percent, callback) {
        function check() {
            var doc = document.documentElement;
            var scrollable = doc.scrollHeight - window.innerHeight;
            var current = scrollable > 0 ? (window.pageYOffset / scrollable) * 100 : 100;
            if (current >= percent) {
                window.removeEventListener('scroll', check);
                callback();
            }
        }
        window.addEventListener('scroll', check, { passive: true });
        check();
    }

    function onExitIntent(callback) {
        var isTouch = window.matchMedia && window.matchMedia('(hover: none)').matches;
        if (isTouch || isMobile()) {
            setTimeout(callback, EXIT_FALLBACK_DELAY * 1000);
            return;
        }

        function handler(e) {
            if (!e.relatedTarget && e.clientY <= 0) {
                document.removeEventListener('mouseout', handler);
                callback();
            }
        }
        // Small grace period: ignore the mouse leaving right after page load
        setTimeout(function () {
            document.addEventListener('mouseout', handler);
        }, 3000);
    }

    function schedule(popup) {
        var value = parseInt(popup.getAttribute('data-trigger-value'), 10) || 0;
        var show = function () { open(popup); };

        switch (popup.getAttribute('data-trigger')) {
            case 'scroll':
                onScrollPercent(value, show);
                break;
            case 'exit':
                onExitIntent(show);
                break;
            default:
                setTimeout(show, value * 1000);
        }
    }

    function init() {
        var popups = document.querySelectorAll('dialog.flaveo-popup');
        var popup = null;
        var i;

        // Only one popup per page: the first eligible one in the admin order
        for (i = 0; i < popups.length; i++) {
            if (isEligible(popups[i])) {
                popup = popups[i];
                break;
            }
        }
        if (!popup) {
            return;
        }

        // Load the picture now (quietly), so it is ready when the popup opens
        Array.prototype.forEach.call(popup.querySelectorAll('img[data-src]'), function (img) {
            img.src = img.getAttribute('data-src');
            img.removeAttribute('data-src');
        });

        bind(popup);
        schedule(popup);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
