<?php

namespace Plugins\Kimkee\Pwa\Services;

use App\Rules\SafeLayoutExpressions;
use App\Services\PluginSettingsService;
use App\Support\AssetUrl;

/**
 * PWA 설정 해석·정규화 및 매니페스트 데이터 생성 서비스.
 */
class PwaConfigService
{
    public const IDENTIFIER = 'kimkee-pwa';

    /**
     * 허용 화면 표시 모드.
     *
     * @var array<int, string>
     */
    private const ALLOWED_DISPLAYS = ['standalone', 'fullscreen', 'minimal-ui', 'browser'];

    /**
     * 허용 화면 방향.
     *
     * @var array<int, string>
     */
    private const ALLOWED_ORIENTATIONS = ['any', 'portrait', 'landscape'];

    /**
     * 플러그인 설정 전체를 기본값·정규화 규칙에 맞춰 반환합니다.
     *
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        $raw = app(PluginSettingsService::class)->get(self::IDENTIFIER);
        $settings = is_array($raw) ? $raw : [];

        $appName = trim((string) ($settings['app_name'] ?? ''));
        if ($appName === '') {
            $appName = (string) config('app.name', '그누보드7');
        }

        $shortName = trim((string) ($settings['short_name'] ?? ''));
        if ($shortName === '') {
            $shortName = $appName;
        }

        $description = trim((string) ($settings['description'] ?? ''));
        $startUrl = $this->normalizeStartUrl((string) ($settings['start_url'] ?? '/'));

        $display = (string) ($settings['display'] ?? 'standalone');
        if (! in_array($display, self::ALLOWED_DISPLAYS, true)) {
            $display = 'standalone';
        }

        $orientation = (string) ($settings['orientation'] ?? 'any');
        if (! in_array($orientation, self::ALLOWED_ORIENTATIONS, true)) {
            $orientation = 'any';
        }

        $themeColor = $this->normalizeHexColor((string) ($settings['theme_color'] ?? '#ffffff'), '#ffffff');
        $themeColorDark = $this->normalizeHexColor((string) ($settings['theme_color_dark'] ?? '#1e2939'), '#1e2939');
        $backgroundColor = $this->normalizeHexColor((string) ($settings['background_color'] ?? '#ffffff'), '#ffffff');

        $cacheVersion = trim((string) ($settings['cache_version'] ?? 'v1'));
        if ($cacheVersion === '' || preg_match('/^[A-Za-z0-9._-]{1,32}$/', $cacheVersion) !== 1) {
            $cacheVersion = 'v1';
        }

        $offlineTitle = trim((string) ($settings['offline_title'] ?? ''));
        if ($offlineTitle === '') {
            $offlineTitle = '오프라인 상태입니다';
        }

        $offlineMessage = trim((string) ($settings['offline_message'] ?? ''));
        if ($offlineMessage === '') {
            $offlineMessage = '인터넷 연결을 확인한 뒤 다시 시도해 주세요.';
        }

        return [
            'enabled' => (bool) ($settings['enabled'] ?? true),
            'sw_enabled' => (bool) ($settings['sw_enabled'] ?? true),
            'app_name' => $appName,
            'short_name' => $shortName,
            'description' => $description,
            'start_url' => $startUrl,
            'display' => $display,
            'orientation' => $orientation,
            'theme_color' => $themeColor,
            'theme_color_dark' => $themeColorDark,
            'background_color' => $backgroundColor,
            'icon_192_url' => $this->resolveIconUrl((string) ($settings['icon_192_url'] ?? ''), '192'),
            'icon_512_url' => $this->resolveIconUrl((string) ($settings['icon_512_url'] ?? ''), '512'),
            'icon_maskable_url' => $this->resolveIconUrl((string) ($settings['icon_maskable_url'] ?? ''), 'maskable-512'),
            'apple_touch_icon_url' => $this->resolveIconUrl((string) ($settings['apple_touch_icon_url'] ?? ''), '180'),
            'cache_version' => $cacheVersion,
            'offline_title' => $offlineTitle,
            'offline_message' => $offlineMessage,
        ];
    }

    /**
     * 사이트 마운트 접두사(루트면 빈 문자열, 하위 폴더면 `/g7`).
     */
    public function basePath(): string
    {
        return AssetUrl::basePrefix();
    }

    /**
     * 매니페스트 URL 을 반환합니다.
     */
    public function manifestUrl(): string
    {
        return $this->basePath().'/plugins/'.self::IDENTIFIER.'/manifest.webmanifest';
    }

    /**
     * 서비스 워커 URL 을 반환합니다.
     */
    public function serviceWorkerUrl(): string
    {
        return $this->basePath().'/plugins/'.self::IDENTIFIER.'/sw.js';
    }

    /**
     * 오프라인 안내 페이지 URL 을 반환합니다.
     */
    public function offlineUrl(): string
    {
        return $this->basePath().'/plugins/'.self::IDENTIFIER.'/offline';
    }

    /**
     * 오프라인 스타일시트 URL 을 반환합니다.
     */
    public function offlineCssUrl(): string
    {
        return $this->basePath().'/plugins/'.self::IDENTIFIER.'/offline.css';
    }

    /**
     * 서비스 워커 scope 경로를 반환합니다.
     */
    public function scopePath(): string
    {
        $base = $this->basePath();

        return $base === '' ? '/' : $base.'/';
    }

    /**
     * Web App Manifest JSON 배열을 생성합니다.
     *
     * @return array<string, mixed>
     */
    public function buildManifest(): array
    {
        $s = $this->settings();
        $scope = $this->scopePath();

        $manifest = [
            'id' => $s['start_url'],
            'name' => $s['app_name'],
            'short_name' => $s['short_name'],
            'start_url' => $s['start_url'],
            'scope' => $scope,
            'display' => $s['display'],
            'orientation' => $s['orientation'],
            'theme_color' => $s['theme_color'],
            'background_color' => $s['background_color'],
            'lang' => str_replace('_', '-', app()->getLocale()),
            'icons' => [
                [
                    'src' => $s['icon_192_url'],
                    'sizes' => '192x192',
                    'type' => $this->guessMimeType($s['icon_192_url']),
                    'purpose' => 'any',
                ],
                [
                    'src' => $s['icon_512_url'],
                    'sizes' => '512x512',
                    'type' => $this->guessMimeType($s['icon_512_url']),
                    'purpose' => 'any',
                ],
                [
                    'src' => $s['icon_maskable_url'],
                    'sizes' => '512x512',
                    'type' => $this->guessMimeType($s['icon_maskable_url']),
                    'purpose' => 'maskable',
                ],
            ],
        ];

        if ($s['description'] !== '') {
            $manifest['description'] = $s['description'];
        }

        return $manifest;
    }

    /**
     * 같은 출처 경로인지 판정합니다.
     */
    public function isSameOriginPath(string $url): bool
    {
        if ($url === '') {
            return false;
        }

        $normalized = SafeLayoutExpressions::normalizeForOriginCheck($url);
        if (str_starts_with($normalized, '//')) {
            return false;
        }
        if (preg_match('/^[a-z][a-z0-9+.\-]*:/i', $normalized) === 1) {
            return false;
        }

        return str_starts_with($normalized, '/');
    }

    /**
     * 안전한 아이콘 URL(같은 출처 경로 또는 https://)인지 판정합니다.
     */
    public function isSafeIconUrl(string $url): bool
    {
        if (preg_match('#^https://[^\s/]#i', $url) === 1) {
            return true;
        }

        return $this->isSameOriginPath($url);
    }

    /**
     * 시작 URL 을 같은 출처 경로로 정규화합니다.
     */
    private function normalizeStartUrl(string $startUrl): string
    {
        $trimmed = trim($startUrl);
        if ($trimmed === '' || ! $this->isSameOriginPath($trimmed)) {
            return $this->scopePath();
        }

        return $trimmed;
    }

    /**
     * HEX 색상을 `#RRGGBB` 형식으로 정규화합니다.
     */
    private function normalizeHexColor(string $value, string $fallback): string
    {
        $trimmed = trim($value);
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $trimmed) === 1) {
            return strtolower($trimmed);
        }
        if (preg_match('/^#([0-9a-fA-F])([0-9a-fA-F])([0-9a-fA-F])$/', $trimmed, $m) === 1) {
            return strtolower('#'.$m[1].$m[1].$m[2].$m[2].$m[3].$m[3]);
        }

        return $fallback;
    }

    /**
     * 아이콘 URL 을 해석합니다 (비어 있거나 안전하지 않으면 기본 내장 아이콘 사용).
     */
    private function resolveIconUrl(string $url, string $defaultName): string
    {
        $trimmed = trim($url);
        if ($trimmed !== '' && $this->isSafeIconUrl($trimmed)) {
            return $trimmed;
        }

        return $this->basePath().'/plugins/'.self::IDENTIFIER.'/icons/'.$defaultName.'.png';
    }

    /**
     * 확장자 기준으로 아이콘 MIME 타입을 추정합니다.
     */
    private function guessMimeType(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?: '';
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            default => 'image/png',
        };
    }
}
