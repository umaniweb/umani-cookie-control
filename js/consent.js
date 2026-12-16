(function () {
    'use strict';

    var COOKIE_NAME = 'umani_consent';
    var CONSENT_DAYS = 365;
    var PREFERENCES_HASH = '#umani-cc-preferences';
    var opener = null;

    function getCookie(name) {
        var match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
        return match ? decodeURIComponent(match[1]) : null;
    }

    function setCookie(name, value, days) {
        var d = new Date();
        d.setTime(d.getTime() + days * 86400000);
        document.cookie = name + '=' + encodeURIComponent(value) +
            ';expires=' + d.toUTCString() +
            ';path=/;SameSite=Lax;Secure';
    }

    function getSavedConsent() {
        var raw = getCookie(COOKIE_NAME);
        if (!raw) {
            // Migration from old cookie format
            var legacy = getCookie('cookie_consent');
            if (legacy === '1') {
                return acceptAll(false);
            }
            if (legacy === '0') {
                return null;
            }
            return null;
        }
        try {
            var parsed = JSON.parse(raw);
            return typeof parsed === 'object' ? parsed : null;
        } catch (e) {
            return null;
        }
    }

    function getCategories() {
        return (window.umaniCC && window.umaniCC.categories) || {};
    }

    function buildChoices(accepted) {
        var categories = getCategories();
        var choices = {};
        for (var key in categories) {
            if (categories[key].required) {
                choices[key] = true;
            } else {
                choices[key] = !!accepted;
            }
        }
        return choices;
    }

    function acceptAll(save) {
        var choices = buildChoices(true);
        if (save !== false) {
            saveConsent(choices);
        }
        return choices;
    }

    function rejectAll() {
        var choices = buildChoices(false);
        saveConsent(choices);
        return choices;
    }

    function saveConsent(choices) {
        setCookie(COOKIE_NAME, JSON.stringify(choices), CONSENT_DAYS);

        if (typeof umaniUpdateConsent === 'function') {
            umaniUpdateConsent(choices);
        }

        // Remove legacy cookie
        document.cookie = 'cookie_consent=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/;Secure';
    }

    function hideBanner() {
        var wrap = document.getElementById('umani-cc-wrap');
        if (!wrap) return;

        if (!wrap.classList.contains('umani-cc-visible')) {
            wrap.setAttribute('hidden', '');
            return;
        }

        var done = false;
        function finish() {
            if (done) return;
            done = true;
            wrap.removeEventListener('transitionend', onEnd);
            wrap.setAttribute('hidden', '');
        }
        function onEnd(e) {
            if (e.target === wrap) finish();
        }

        wrap.classList.remove('umani-cc-visible');
        wrap.addEventListener('transitionend', onEnd);
        // Fallback when no transition runs; must outlast the 0.4s transition in banner.css.
        setTimeout(finish, 600);
    }

    function showBanner() {
        var wrap = document.getElementById('umani-cc-wrap');
        if (wrap) {
            wrap.removeAttribute('hidden');
            // Force reflow for animation
            void wrap.offsetHeight;
            wrap.classList.add('umani-cc-visible');
        }
    }

    function showMainView() {
        var main = document.getElementById('umani-cc-main');
        var prefs = document.getElementById('umani-cc-preferences');
        if (main) main.removeAttribute('hidden');
        if (prefs) prefs.setAttribute('hidden', '');
    }

    function showPreferencesView() {
        var main = document.getElementById('umani-cc-main');
        var prefs = document.getElementById('umani-cc-preferences');
        if (main) main.setAttribute('hidden', '');
        if (prefs) prefs.removeAttribute('hidden');
    }

    function getTogglesChoices() {
        var toggles = document.querySelectorAll('.umani-cc-toggle');
        var choices = {};
        for (var i = 0; i < toggles.length; i++) {
            var toggle = toggles[i];
            var cat = toggle.getAttribute('data-category');
            if (cat) {
                choices[cat] = toggle.checked;
            }
        }
        return choices;
    }

    function setToggles(choices) {
        var toggles = document.querySelectorAll('.umani-cc-toggle');
        for (var i = 0; i < toggles.length; i++) {
            if (!toggles[i].disabled) {
                toggles[i].checked = !!choices && choices[toggles[i].getAttribute('data-category')] === true;
            }
        }
    }

    function openBanner(trigger) {
        opener = trigger || null;
        setToggles(getSavedConsent());
        showMainView();
        showBanner();
        var first = document.querySelector('#umani-cc-main button');
        if (first) first.focus();
    }

    function closeBanner() {
        hideBanner();
        if (opener) opener.focus();
        opener = null;
    }

    function preferencesLink(target) {
        var link = target && target.closest ? target.closest('a[href]') : null;
        var href = link ? link.getAttribute('href') : '';
        return href.slice(-PREFERENCES_HASH.length) === PREFERENCES_HASH ? link : null;
    }

    function init() {
        var acceptBtn = document.getElementById('umani-cc-accept');
        var rejectBtn = document.getElementById('umani-cc-reject');
        var settingsBtn = document.getElementById('umani-cc-settings-toggle');
        var saveBtn = document.getElementById('umani-cc-save');

        if (acceptBtn) {
            acceptBtn.addEventListener('click', function () {
                acceptAll(true);
                closeBanner();
            });
        }

        if (rejectBtn) {
            rejectBtn.addEventListener('click', function () {
                rejectAll();
                closeBanner();
            });
        }

        if (settingsBtn) {
            settingsBtn.addEventListener('click', function () {
                setToggles(getSavedConsent());
                showPreferencesView();
            });
        }

        if (saveBtn) {
            saveBtn.addEventListener('click', function () {
                saveConsent(getTogglesChoices());
                closeBanner();
            });
        }

        document.addEventListener('click', function (e) {
            var link = preferencesLink(e.target);
            if (link) {
                e.preventDefault();
                openBanner(link);
            }
        });

        if (window.location.hash === PREFERENCES_HASH) {
            openBanner(null);
        } else if (getSavedConsent()) {
            hideBanner();
        } else {
            showBanner();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
