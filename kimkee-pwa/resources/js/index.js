(function () {
    'use strict';

    if (typeof window === 'undefined' || !('serviceWorker' in navigator)) {
        return;
    }

    var config = window.G7Config || {};
    var basePath = typeof config.basePath === 'string' ? config.basePath.replace(/\/+$/, '') : '';
    var pathname = window.location.pathname || '/';

    // 관리자 화면에서는 등록/해제를 수행하지 않음 (사용자 화면 전용)
    if (pathname === basePath + '/admin' || pathname.indexOf(basePath + '/admin/') === 0) {
        return;
    }

    var pluginConfig = (config.plugins && config.plugins['kimkee-pwa']) || {};
    var enabled = pluginConfig.enabled !== false;
    var swEnabled = pluginConfig.sw_enabled !== false;
    var cacheVersion = typeof pluginConfig.cache_version === 'string' && pluginConfig.cache_version
        ? pluginConfig.cache_version
        : 'v1';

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
