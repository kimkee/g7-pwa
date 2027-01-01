<?php

namespace Plugins\Kimkee\Pwa\Listeners;

use App\Contracts\Extension\HookListenerInterface;
use Plugins\Kimkee\Pwa\Services\PwaConfigService;

/**
 * 사용자 셸 `<head>` 에 PWA 매니페스트·아이콘·메타 태그를 주입하는 필터 리스너.
 *
 * `core.shell.filter_head_tags` 는 엄격 CSP 호환을 위해 `meta`·`link` 태그만 허용합니다.
 */
class ShellHeadTagsListener implements HookListenerInterface
{
    /**
     * 구독할 훅 목록 반환.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getSubscribedHooks(): array
    {
        return [
            'core.shell.filter_head_tags' => [
                'method' => 'appendPwaTags',
                'priority' => 20,
                'type' => 'filter',
            ],
        ];
    }

    /**
     * HookListenerInterface 기본 핸들러 (미사용).
     */
    public function handle(...$args): void {}

    /**
     * 사용자 셸 head 태그 목록에 PWA 태그를 추가합니다.
     *
     * @param  mixed  $tags  기존 태그 목록
     * @param  mixed  $context  셸 문맥 (`shell`, `path`, `locale`, `templateIdentifier`)
     * @return array<int, array<string, mixed>>
     */
    public function appendPwaTags(mixed $tags, mixed $context = []): array
    {
        $list = is_array($tags) ? $tags : [];
        $shell = is_array($context) ? ($context['shell'] ?? null) : null;

        if ($shell !== 'user') {
            return $list;
        }

        $service = app(PwaConfigService::class);
        $settings = $service->settings();

        if (! $settings['enabled']) {
            return $list;
        }

        $manifestHref = $service->manifestUrl().'?v='.rawurlencode($settings['cache_version']);

        $list[] = [
            'tag' => 'link',
            'attrs' => [
                'rel' => 'manifest',
                'href' => $manifestHref,
                'crossorigin' => 'use-credentials',
            ],
        ];

        $list[] = [
            'tag' => 'meta',
            'attrs' => [
                'name' => 'theme-color',
                'content' => $settings['theme_color'],
                'media' => '(prefers-color-scheme: light)',
            ],
        ];

        $list[] = [
            'tag' => 'meta',
            'attrs' => [
                'name' => 'theme-color',
                'content' => $settings['theme_color_dark'],
                'media' => '(prefers-color-scheme: dark)',
            ],
        ];

        $list[] = [
            'tag' => 'meta',
            'attrs' => [
                'name' => 'mobile-web-app-capable',
                'content' => 'yes',
            ],
        ];

        $list[] = [
            'tag' => 'meta',
            'attrs' => [
                'name' => 'apple-mobile-web-app-capable',
                'content' => 'yes',
            ],
        ];

        $list[] = [
            'tag' => 'meta',
            'attrs' => [
                'name' => 'apple-mobile-web-app-status-bar-style',
                'content' => 'default',
            ],
        ];

        $list[] = [
            'tag' => 'meta',
            'attrs' => [
                'name' => 'apple-mobile-web-app-title',
                'content' => $settings['short_name'],
            ],
        ];

        $list[] = [
            'tag' => 'link',
            'attrs' => [
                'rel' => 'apple-touch-icon',
                'sizes' => '180x180',
                'href' => $settings['apple_touch_icon_url'],
            ],
        ];

        return $list;
    }
}
