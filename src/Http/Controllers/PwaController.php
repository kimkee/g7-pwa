<?php

namespace Plugins\Kimkee\Pwa\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Plugins\Kimkee\Pwa\Services\PwaConfigService;

/**
 * PWA 매니페스트, 서비스 워커, 오프라인 안내 페이지, 기본 아이콘 응답 컨트롤러.
 */
class PwaController extends Controller
{
    /**
     * 내장 기본 아이콘 허용 이름 목록.
     *
     * @var array<int, string>
     */
    private const ALLOWED_ICONS = ['180', '192', '512', 'maskable-512'];

    /**
     * Web App Manifest JSON 응답.
     */
    public function manifest(PwaConfigService $service): Response
    {
        $settings = $service->settings();
        if (! $settings['enabled']) {
            return response('', 404);
        }

        $json = json_encode(
            $service->buildManifest(),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
        );

        return response($json ?: '{}', 200, [
            'Content-Type' => 'application/manifest+json; charset=utf-8',
            'Cache-Control' => 'public, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * 안전한 서비스 워커 JavaScript 응답.
     *
     * HTML 문서·API·관리자 경로·POST 등은 캐시하지 않아 그누보드7의 CSRF 토큰과 세션 상태를 보호합니다.
     */
    public function serviceWorker(PwaConfigService $service): Response
    {
        $settings = $service->settings();
        $scope = $service->scopePath();

        if (! $settings['enabled'] || ! $settings['sw_enabled']) {
            $script = <<<'JS'
/* kimkee-pwa disabled: self-unregister and clean plugin caches */
self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(
            keys.filter((k) => k.startsWith('kimkee-pwa-')).map((k) => caches.delete(k))
        );
        await self.registration.unregister();
        const clients = await self.clients.matchAll({ type: 'window' });
        for (const client of clients) {
            client.postMessage({ type: 'kimkee-pwa:unregistered' });
        }
    })());
});
JS;

            return response($script, 200, [
                'Content-Type' => 'application/javascript; charset=utf-8',
                'Service-Worker-Allowed' => $scope,
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $basePath = $service->basePath();
        $cacheName = 'kimkee-pwa-'.$settings['cache_version'];
        $precache = [$service->offlineUrl(), $service->offlineCssUrl()];

        if ($service->isSameOriginPath($settings['icon_192_url'])) {
            $precache[] = $settings['icon_192_url'];
        }

        $config = [
            'cacheName' => $cacheName,
            'basePath' => $basePath,
            'offlineUrl' => $service->offlineUrl(),
            'precache' => array_values(array_unique($precache)),
            'swPrefix' => $basePath.'/plugins/'.PwaConfigService::IDENTIFIER.'/sw.js',
            'manifestPrefix' => $basePath.'/plugins/'.PwaConfigService::IDENTIFIER.'/manifest.webmanifest',
        ];

        $configJson = json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $script = <<<JS
/* kimkee-pwa safe service worker (no HTML/API/CSRF caching) */
const KPWA_CONFIG = {$configJson};

self.addEventListener('install', (event) => {
    event.waitUntil((async () => {
        const cache = await caches.open(KPWA_CONFIG.cacheName);
        await Promise.allSettled(
            KPWA_CONFIG.precache.map((url) =>
                cache.add(new Request(url, { cache: 'reload' }))
            )
        );
        await self.skipWaiting();
    })());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(
            keys
                .filter((k) => k.startsWith('kimkee-pwa-') && k !== KPWA_CONFIG.cacheName)
                .map((k) => caches.delete(k))
        );
        await self.clients.claim();
    })());
});

function kpwaIsExcludedPath(pathname) {
    const base = KPWA_CONFIG.basePath;
    const rel = base && pathname.startsWith(base) ? pathname.slice(base.length) : pathname;
    return (
        rel.startsWith('/api/') ||
        rel === '/api' ||
        rel.startsWith('/admin/') ||
        rel === '/admin' ||
        rel.startsWith('/install/') ||
        rel === '/install' ||
        rel.startsWith('/_boost') ||
        rel === '/dev' ||
        pathname.startsWith(KPWA_CONFIG.swPrefix) ||
        pathname.startsWith(KPWA_CONFIG.manifestPrefix)
    );
}

function kpwaIsStaticAsset(request, pathname) {
    const base = KPWA_CONFIG.basePath;
    const rel = base && pathname.startsWith(base) ? pathname.slice(base.length) : pathname;
    if (rel.startsWith('/build/') || rel.startsWith('/assets/') || rel.startsWith('/plugins/kimkee-pwa/icons/')) {
        return true;
    }
    return ['style', 'script', 'font', 'image'].includes(request.destination) &&
        /\.(?:css|js|mjs|woff2?|ttf|otf|png|jpg|jpeg|webp|gif|svg|ico)$/i.test(pathname);
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    if (kpwaIsExcludedPath(url.pathname)) {
        return;
    }

    // 페이지 이동(HTML)은 항상 네트워크 우선이며, 절대 캐시하지 않음 (CSRF·세션 보호)
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(async () => {
                const cache = await caches.open(KPWA_CONFIG.cacheName);
                const cached = await cache.match(KPWA_CONFIG.offlineUrl);
                return cached || new Response('Offline', {
                    status: 503,
                    headers: { 'Content-Type': 'text/plain; charset=utf-8' },
                });
            })
        );
        return;
    }

    // 오프라인 리소스는 캐시 우선
    if (url.pathname === KPWA_CONFIG.offlineUrl || url.pathname === KPWA_CONFIG.offlineUrl + '.css') {
        event.respondWith(
            caches.match(request).then((cached) => cached || fetch(request))
        );
        return;
    }

    // 정적 자산만 Stale-While-Revalidate
    if (!kpwaIsStaticAsset(request, url.pathname)) {
        return;
    }

    event.respondWith((async () => {
        const cache = await caches.open(KPWA_CONFIG.cacheName);
        const cached = await cache.match(request);

        const networkPromise = fetch(request)
            .then((response) => {
                if (
                    response &&
                    response.ok &&
                    response.type === 'basic' &&
                    !response.headers.get('Set-Cookie')
                ) {
                    cache.put(request, response.clone()).catch(() => {});
                }
                return response;
            })
            .catch(() => undefined);

        if (cached) {
            event.waitUntil(networkPromise);
            return cached;
        }

        const networkResponse = await networkPromise;
        return networkResponse || Response.error();
    })());
});
JS;

        return response($script, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Service-Worker-Allowed' => $scope,
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * 오프라인 안내 HTML 응답 (엄격 CSP 호환 — 인라인 스크립트·스타일 없음).
     */
    public function offline(PwaConfigService $service): Response
    {
        $s = $service->settings();
        $lang = htmlspecialchars(str_replace('_', '-', app()->getLocale()), ENT_QUOTES, 'UTF-8');
        $title = htmlspecialchars($s['offline_title'], ENT_QUOTES, 'UTF-8');
        $message = htmlspecialchars($s['offline_message'], ENT_QUOTES, 'UTF-8');
        $appName = htmlspecialchars($s['app_name'], ENT_QUOTES, 'UTF-8');
        $startUrl = htmlspecialchars($s['start_url'], ENT_QUOTES, 'UTF-8');
        $themeColor = htmlspecialchars($s['theme_color'], ENT_QUOTES, 'UTF-8');
        $cssUrl = htmlspecialchars($service->offlineCssUrl(), ENT_QUOTES, 'UTF-8');
        $iconUrl = htmlspecialchars($s['icon_192_url'], ENT_QUOTES, 'UTF-8');

        $html = <<<HTML
<!DOCTYPE html>
<html lang="{$lang}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="{$themeColor}">
    <title>{$title} - {$appName}</title>
    <link rel="stylesheet" href="{$cssUrl}">
</head>
<body>
    <main class="kpwa-offline">
        <div class="kpwa-offline__card">
            <img class="kpwa-offline__icon" src="{$iconUrl}" alt="{$appName}" width="72" height="72">
            <h1 class="kpwa-offline__title">{$title}</h1>
            <p class="kpwa-offline__message">{$message}</p>
            <a class="kpwa-offline__button" href="{$startUrl}">다시 시도</a>
        </div>
    </main>
</body>
</html>
HTML;

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'public, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * 오프라인 안내 페이지 전용 스타일시트 응답.
     */
    public function offlineCss(PwaConfigService $service): Response
    {
        $s = $service->settings();
        $themeColor = preg_match('/^#[0-9a-fA-F]{6}$/', $s['theme_color']) === 1 ? $s['theme_color'] : '#ffffff';
        $themeColorDark = preg_match('/^#[0-9a-fA-F]{6}$/', $s['theme_color_dark']) === 1 ? $s['theme_color_dark'] : '#1e2939';
        $backgroundColor = preg_match('/^#[0-9a-fA-F]{6}$/', $s['background_color']) === 1 ? $s['background_color'] : '#ffffff';

        // 라이트 테마 색상이 너무 밝으면(#ffffff 등) 오프라인 버튼은 다크 테마 색상으로 대비를 확보
        $r = hexdec(substr($themeColor, 1, 2));
        $g = hexdec(substr($themeColor, 3, 2));
        $b = hexdec(substr($themeColor, 5, 2));
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
        $lightButtonBg = $luminance > 0.72 ? $themeColorDark : $themeColor;

        $css = <<<CSS
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Noto Sans KR", sans-serif;
    background-color: {$backgroundColor};
    color: #111827;
}

.kpwa-offline {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1.5rem;
}

.kpwa-offline__card {
    width: 100%;
    max-width: 24rem;
    text-align: center;
    padding: 2rem 1.5rem;
    border: 1px solid #e5e7eb;
    border-radius: 1rem;
    background-color: #ffffff;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
}

.kpwa-offline__icon {
    border-radius: 1rem;
    margin-bottom: 1rem;
}

.kpwa-offline__title {
    margin: 0 0 0.5rem;
    font-size: 1.25rem;
    font-weight: 700;
    color: #111827;
}

.kpwa-offline__message {
    margin: 0 0 1.5rem;
    font-size: 0.9375rem;
    line-height: 1.5;
    color: #4b5563;
}

.kpwa-offline__button {
    display: inline-block;
    padding: 0.625rem 1.25rem;
    border-radius: 0.5rem;
    background-color: {$lightButtonBg};
    color: #ffffff;
    font-size: 0.9375rem;
    font-weight: 600;
    text-decoration: none;
}

@media (prefers-color-scheme: dark) {
    body {
        background-color: #0f172a;
        color: #f8fafc;
    }

    .kpwa-offline__card {
        border-color: #334155;
        background-color: #1e293b;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.35);
    }

    .kpwa-offline__title {
        color: #f8fafc;
    }

    .kpwa-offline__message {
        color: #cbd5e1;
    }

    .kpwa-offline__button {
        background-color: #f8fafc;
        color: {$themeColorDark};
    }
}
CSS;

        return response($css, 200, [
            'Content-Type' => 'text/css; charset=utf-8',
            'Cache-Control' => 'public, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * 내장 기본 PNG 아이콘 응답.
     */
    public function icon(string $name): Response
    {
        if (! in_array($name, self::ALLOWED_ICONS, true)) {
            return response('', 404);
        }

        $path = dirname(__DIR__, 3).'/assets/pwa/icon-'.$name.'.png';
        if (! is_file($path)) {
            return response('', 404);
        }

        $bytes = file_get_contents($path);
        if ($bytes === false) {
            return response('', 404);
        }

        return response($bytes, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
