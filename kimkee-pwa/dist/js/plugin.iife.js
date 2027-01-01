(function () {
    'use strict';

    if (typeof window === 'undefined') {
        return;
    }

    var config = window.G7Config || {};
    var basePath = typeof config.basePath === 'string' ? config.basePath.replace(/\/+$/, '') : '';
    var pathname = window.location.pathname || '/';

    // 관리자 화면에서는 등록/해제 및 테마 색상 동기화를 수행하지 않음 (사용자 화면 전용)
    if (pathname === basePath + '/admin' || pathname.indexOf(basePath + '/admin/') === 0) {
        return;
    }

    var pluginConfig = (config.plugins && config.plugins['kimkee-pwa']) || {};
    var enabled = pluginConfig.enabled !== false;
    var swEnabled = pluginConfig.sw_enabled !== false;
    var cacheVersion = typeof pluginConfig.cache_version === 'string' && pluginConfig.cache_version
        ? pluginConfig.cache_version
        : 'v1';

    function normalizeHex(value, fallback) {
        if (typeof value !== 'string') {
            return fallback;
        }
        var trimmed = value.trim();
        if (/^#[0-9a-fA-F]{6}$/.test(trimmed)) {
            return trimmed.toLowerCase();
        }
        var shortMatch = trimmed.match(/^#([0-9a-fA-F])([0-9a-fA-F])([0-9a-fA-F])$/);
        if (shortMatch) {
            return ('#' + shortMatch[1] + shortMatch[1] + shortMatch[2] + shortMatch[2] + shortMatch[3] + shortMatch[3]).toLowerCase();
        }
        return fallback;
    }

    var lightThemeColor = normalizeHex(pluginConfig.theme_color, '#ffffff');
    var darkThemeColor = normalizeHex(pluginConfig.theme_color_dark, '#1e2939');

    function isDarkMode() {
        var root = document.documentElement;
        var scheme = root ? root.getAttribute('data-g7-color-scheme') : null;
        if (scheme === 'dark') {
            return true;
        }
        if (scheme === 'light') {
            return false;
        }
        if (root && root.classList && root.classList.contains('dark')) {
            return true;
        }
        try {
            var stored = window.localStorage ? window.localStorage.getItem('g7_color_scheme') : null;
            if (stored === 'dark') {
                return true;
            }
            if (stored === 'light') {
                return false;
            }
        } catch (e) {}

        return !!(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
    }

    function applyThemeColor() {
        if (!enabled || !document.head) {
            return;
        }

        var color = isDarkMode() ? darkThemeColor : lightThemeColor;
        var metas = document.head.querySelectorAll('meta[name="theme-color"]');
        var primary = null;

        if (metas.length > 0) {
            primary = metas[0];
            for (var i = 1; i < metas.length; i++) {
                if (metas[i].parentNode) {
                    metas[i].parentNode.removeChild(metas[i]);
                }
            }
        } else {
            primary = document.createElement('meta');
            primary.setAttribute('name', 'theme-color');
            document.head.appendChild(primary);
        }

        if (primary.hasAttribute('media')) {
            primary.removeAttribute('media');
        }
        if (primary.getAttribute('content') !== color) {
            primary.setAttribute('content', color);
        }
    }

    // 라이트/다크 전환 즉시 상단 테마 색상을 동기화
    if (enabled) {
        applyThemeColor();

        if (typeof MutationObserver === 'function' && document.documentElement) {
            var observer = new MutationObserver(applyThemeColor);
            observer.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['data-g7-color-scheme', 'class']
            });
        }

        if (window.matchMedia) {
            var mq = window.matchMedia('(prefers-color-scheme: dark)');
            if (typeof mq.addEventListener === 'function') {
                mq.addEventListener('change', applyThemeColor);
            } else if (typeof mq.addListener === 'function') {
                mq.addListener(applyThemeColor);
            }
        }
    }

    if (!('serviceWorker' in navigator)) {
        return;
    }

    var swBaseUrl = basePath + '/plugins/kimkee-pwa/sw.js';
    var swUrl = swBaseUrl + '?v=' + encodeURIComponent(cacheVersion);
    var scope = (basePath || '') + '/';

    function isOwnRegistration(registration) {
        var scriptUrl = (registration.active && registration.active.scriptURL)
            || (registration.installing && registration.installing.scriptURL)
            || (registration.waiting && registration.waiting.scriptURL)
            || '';
        return scriptUrl.indexOf('/plugins/kimkee-pwa/sw.js') !== -1;
    }

    function unregisterOwnServiceWorkers() {
        navigator.serviceWorker.getRegistrations()
            .then(function (registrations) {
                return Promise.all(
                    registrations
                        .filter(isOwnRegistration)
                        .map(function (registration) {
                            return registration.unregister();
                        })
                );
            })
            .then(function () {
                if ('caches' in window) {
                    return caches.keys().then(function (keys) {
                        return Promise.all(
                            keys
                                .filter(function (k) { return k.indexOf('kimkee-pwa-') === 0; })
                                .map(function (k) { return caches.delete(k); })
                        );
                    });
                }
            })
            .catch(function () {});
    }

    function registerServiceWorker() {
        navigator.serviceWorker.register(swUrl, { scope: scope }).catch(function () {});
    }

    var run = function () {
        if (enabled && swEnabled) {
            registerServiceWorker();
        } else {
            unregisterOwnServiceWorkers();
        }
    };

    if (document.readyState === 'complete') {
        run();
    } else {
        window.addEventListener('load', run, { once: true });
    }
})();
