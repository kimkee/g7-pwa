<?php

namespace Plugins\Kimkee\Pwa\Listeners;

use App\Contracts\Extension\HookListenerInterface;
use Plugins\Kimkee\Pwa\Services\PwaConfigService;

/**
 * `kimkee-pwa` 플러그인 설정 저장 시 색상·경로·캐시 버전 세부 검증 규칙을 보강합니다.
 */
class SettingsValidationRulesListener implements HookListenerInterface
{
    /**
     * 구독할 훅 목록 반환.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getSubscribedHooks(): array
    {
        return [
            'core.plugin_settings.update_validation_rules' => [
                'method' => 'extendRules',
                'priority' => 10,
                'type' => 'filter',
            ],
        ];
    }

    /**
     * HookListenerInterface 기본 핸들러 (미사용).
     */
    public function handle(...$args): void {}

    /**
     * `kimkee-pwa` 설정 저장 요청일 때만 세부 검증 규칙을 추가합니다.
     *
     * @param  mixed  $rules  기존 검증 규칙
     * @param  mixed  $identifier  플러그인 식별자
     * @return array<string, mixed>
     */
    public function extendRules(mixed $rules, mixed $identifier = null): array
    {
        $list = is_array($rules) ? $rules : [];

        if ($identifier !== PwaConfigService::IDENTIFIER) {
            return $list;
        }

        $service = app(PwaConfigService::class);

        $hexRule = static function (string $attribute, mixed $value, \Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }
            if (! is_string($value) || preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', trim($value)) !== 1) {
                $fail('HEX 색상 형식(#RRGGBB 또는 #RGB)으로 입력해 주세요.');
            }
        };

        $sameOriginPathRule = static function (string $attribute, mixed $value, \Closure $fail) use ($service): void {
            if ($value === null || $value === '') {
                return;
            }
            if (! is_string($value) || ! $service->isSameOriginPath(trim($value))) {
                $fail('/ 로 시작하는 같은 출처 경로만 입력할 수 있습니다.');
            }
        };

        $iconUrlRule = static function (string $attribute, mixed $value, \Closure $fail) use ($service): void {
            if ($value === null || $value === '') {
                return;
            }
            if (! is_string($value) || ! $service->isSafeIconUrl(trim($value))) {
                $fail('/ 로 시작하는 경로 또는 https:// 주소만 입력할 수 있습니다.');
            }
        };

        $cacheVersionRule = static function (string $attribute, mixed $value, \Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }
            if (! is_string($value) || preg_match('/^[A-Za-z0-9._-]{1,32}$/', trim($value)) !== 1) {
                $fail('영문, 숫자, 점(.), 하이픈(-), 밑줄(_)만 최대 32자까지 입력할 수 있습니다.');
            }
        };

        $list['theme_color'][] = $hexRule;
        $list['theme_color_dark'][] = $hexRule;
        $list['background_color'][] = $hexRule;
        $list['start_url'][] = $sameOriginPathRule;
        $list['icon_192_url'][] = $iconUrlRule;
        $list['icon_512_url'][] = $iconUrlRule;
        $list['icon_maskable_url'][] = $iconUrlRule;
        $list['apple_touch_icon_url'][] = $iconUrlRule;
        $list['cache_version'][] = $cacheVersionRule;

        return $list;
    }
}
