<?php

namespace Plugins\Kimkee\Pwa;

use App\Extension\AbstractPlugin;
use Plugins\Kimkee\Pwa\Listeners\SettingsValidationRulesListener;
use Plugins\Kimkee\Pwa\Listeners\ShellHeadTagsListener;

/**
 * 그누보드7 PWA 앱 설정 플러그인.
 *
 * `public/` 이나 코어 파일을 수정하지 않고 플러그인 라우트(`/plugins/kimkee-pwa/...`)와
 * `core.shell.filter_head_tags` 필터 훅으로 웹 앱 매니페스트, 아이콘, 메타 태그,
 * 안전한 서비스 워커(HTML/API/CSRF 비캐시 + 오프라인 안내)를 제공합니다.
 */
class Plugin extends AbstractPlugin
{
    /**
     * 훅 리스너 목록 반환.
     *
     * @return array<class-string>
     */
    public function getHookListeners(): array
    {
        return [
            ShellHeadTagsListener::class,
            SettingsValidationRulesListener::class,
        ];
    }

    /**
     * 플러그인 설정 스키마 반환.
     *
     * 상대 경로(`/assets/...`)와 HEX 색상을 허용하기 위해 URL·색상 필드는 `string` 으로 선언하고
     * `SettingsValidationRulesListener` 에서 세부 검증을 수행합니다.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getSettingsSchema(): array
    {
        return [
            'enabled' => [
                'type' => 'boolean',
                'default' => true,
                'label' => [
                    'ko' => 'PWA 기능 사용',
                    'en' => 'Enable PWA',
                ],
                'hint' => [
                    'ko' => '끄면 매니페스트·메타 태그 출력을 중단하고 등록된 서비스 워커도 자동으로 해제합니다.',
                    'en' => 'When disabled, stops outputting manifest/meta tags and unregisters any active service worker.',
                ],
                'required' => false,
            ],
            'sw_enabled' => [
                'type' => 'boolean',
                'default' => true,
                'label' => [
                    'ko' => '서비스 워커 사용',
                    'en' => 'Enable Service Worker',
                ],
                'hint' => [
                    'ko' => '정적 자산 캐시와 오프라인 안내 페이지를 제공합니다. HTML 문서·API·관리자 경로는 캐시하지 않습니다.',
                    'en' => 'Provides static asset caching and an offline fallback page. Never caches HTML documents, API, or admin paths.',
                ],
                'required' => false,
            ],
            'app_name' => [
                'type' => 'string',
                'default' => '',
                'max' => 100,
                'label' => [
                    'ko' => '앱 이름',
                    'en' => 'App Name',
                ],
                'hint' => [
                    'ko' => '설치 창·스플래시 화면에 표시됩니다. 비워 두면 사이트 이름(APP_NAME)을 사용합니다.',
                    'en' => 'Shown on install prompts and splash screens. Leave blank to use site name (APP_NAME).',
                ],
                'required' => false,
            ],
            'short_name' => [
                'type' => 'string',
                'default' => '',
                'max' => 30,
                'label' => [
                    'ko' => '짧은 앱 이름',
                    'en' => 'Short Name',
                ],
                'hint' => [
                    'ko' => '스마트폰 홈 화면 아이콘 아래에 표시됩니다. 비워 두면 앱 이름을 사용합니다.',
                    'en' => 'Shown under the home screen icon. Leave blank to use the app name.',
                ],
                'required' => false,
            ],
            'description' => [
                'type' => 'string',
                'default' => '',
                'max' => 300,
                'label' => [
                    'ko' => '앱 설명',
                    'en' => 'Description',
                ],
                'hint' => [
                    'ko' => '매니페스트 description 항목에 기록됩니다.',
                    'en' => 'Written to the manifest description field.',
                ],
                'required' => false,
            ],
            'start_url' => [
                'type' => 'string',
                'default' => '/',
                'max' => 255,
                'label' => [
                    'ko' => '시작 URL',
                    'en' => 'Start URL',
                ],
                'hint' => [
                    'ko' => '설치한 앱을 열 때 이동할 경로입니다. / 로 시작하는 같은 출처 경로만 입력하세요.',
                    'en' => 'Path opened when launching the installed app. Must be a same-origin path starting with /.',
                ],
                'required' => false,
            ],
            'display' => [
                'type' => 'enum',
                'default' => 'standalone',
                'options' => ['standalone', 'fullscreen', 'minimal-ui', 'browser'],
                'label' => [
                    'ko' => '화면 표시 모드',
                    'en' => 'Display Mode',
                ],
                'hint' => [
                    'ko' => '보통 주소창이 숨겨지는 standalone(독립 앱)을 권장합니다.',
                    'en' => 'standalone is recommended to hide browser chrome.',
                ],
                'required' => false,
            ],
            'orientation' => [
                'type' => 'enum',
                'default' => 'any',
                'options' => ['any', 'portrait', 'landscape'],
                'label' => [
                    'ko' => '화면 방향',
                    'en' => 'Orientation',
                ],
                'hint' => [
                    'ko' => '설치된 앱의 기본 화면 방향입니다.',
                    'en' => 'Preferred orientation for the installed app.',
                ],
                'required' => false,
            ],
            'theme_color' => [
                'type' => 'string',
                'default' => '#ffffff',
                'max' => 7,
                'label' => [
                    'ko' => '라이트 모드 테마 색상',
                    'en' => 'Light Mode Theme Color',
                ],
                'hint' => [
                    'ko' => '라이트 모드일 때 모바일 브라우저 상단 바 색상입니다. 예: #ffffff',
                    'en' => 'Browser toolbar / status bar color in light mode (e.g. #ffffff).',
                ],
                'required' => false,
            ],
            'theme_color_dark' => [
                'type' => 'string',
                'default' => '#1e2939',
                'max' => 7,
                'label' => [
                    'ko' => '다크 모드 테마 색상',
                    'en' => 'Dark Mode Theme Color',
                ],
                'hint' => [
                    'ko' => '다크 모드일 때 모바일 브라우저 상단 바 색상입니다. 예: #1e2939',
                    'en' => 'Browser toolbar / status bar color in dark mode (e.g. #1e2939).',
                ],
                'required' => false,
            ],
            'background_color' => [
                'type' => 'string',
                'default' => '#ffffff',
                'max' => 7,
                'label' => [
                    'ko' => '시작 화면 배경색',
                    'en' => 'Background Color',
                ],
                'hint' => [
                    'ko' => '앱 실행 직후 스플래시 화면 배경색입니다. 예: #ffffff',
                    'en' => 'Splash screen background color in HEX format (e.g. #ffffff).',
                ],
                'required' => false,
            ],
            'icon_192_url' => [
                'type' => 'string',
                'default' => '',
                'max' => 500,
                'label' => [
                    'ko' => '192×192 아이콘 URL',
                    'en' => '192x192 Icon URL',
                ],
                'hint' => [
                    'ko' => '비워 두면 플러그인 기본 PNG 아이콘을 사용합니다. /경로 또는 https:// 주소 입력 가능.',
                    'en' => 'Leave blank to use the built-in default PNG icon. Supports /path or https:// URL.',
                ],
                'required' => false,
            ],
            'icon_512_url' => [
                'type' => 'string',
                'default' => '',
                'max' => 500,
                'label' => [
                    'ko' => '512×512 아이콘 URL',
                    'en' => '512x512 Icon URL',
                ],
                'hint' => [
                    'ko' => '비워 두면 플러그인 기본 PNG 아이콘을 사용합니다. /경로 또는 https:// 주소 입력 가능.',
                    'en' => 'Leave blank to use the built-in default PNG icon. Supports /path or https:// URL.',
                ],
                'required' => false,
            ],
            'icon_maskable_url' => [
                'type' => 'string',
                'default' => '',
                'max' => 500,
                'label' => [
                    'ko' => '512×512 Maskable 아이콘 URL',
                    'en' => '512x512 Maskable Icon URL',
                ],
                'hint' => [
                    'ko' => 'Android 적응형 아이콘용입니다. 비워 두면 기본 maskable 아이콘을 사용합니다.',
                    'en' => 'Used for Android adaptive icons. Leave blank to use the built-in maskable icon.',
                ],
                'required' => false,
            ],
            'apple_touch_icon_url' => [
                'type' => 'string',
                'default' => '',
                'max' => 500,
                'label' => [
                    'ko' => 'iOS 홈 화면 아이콘 URL (180×180)',
                    'en' => 'iOS Apple Touch Icon URL (180x180)',
                ],
                'hint' => [
                    'ko' => '비워 두면 기본 180×180 PNG 아이콘을 사용합니다.',
                    'en' => 'Leave blank to use the built-in 180x180 PNG icon.',
                ],
                'required' => false,
            ],
            'cache_version' => [
                'type' => 'string',
                'default' => 'v1',
                'max' => 32,
                'label' => [
                    'ko' => '캐시 버전',
                    'en' => 'Cache Version',
                ],
                'hint' => [
                    'ko' => '영문·숫자·점(.)·하이픈(-)·밑줄(_). 값을 바꾸면 브라우저의 정적 캐시와 서비스 워커가 갱신됩니다.',
                    'en' => 'Alphanumeric, dot, hyphen, underscore. Bump this value to refresh static caches and the service worker.',
                ],
                'required' => false,
            ],
            'offline_title' => [
                'type' => 'string',
                'default' => '오프라인 상태입니다',
                'max' => 100,
                'label' => [
                    'ko' => '오프라인 화면 제목',
                    'en' => 'Offline Page Title',
                ],
                'hint' => [
                    'ko' => '네트워크 연결이 끊긴 상태에서 페이지 이동 시 표시할 제목입니다.',
                    'en' => 'Heading shown when navigating while offline.',
                ],
                'required' => false,
            ],
            'offline_message' => [
                'type' => 'string',
                'default' => '인터넷 연결을 확인한 뒤 다시 시도해 주세요.',
                'max' => 300,
                'label' => [
                    'ko' => '오프라인 화면 안내 문구',
                    'en' => 'Offline Page Message',
                ],
                'hint' => [
                    'ko' => '네트워크 연결이 끊긴 상태에서 표시할 안내 문구입니다.',
                    'en' => 'Message shown when navigating while offline.',
                ],
                'required' => false,
            ],
        ];
    }

    /**
     * 플러그인 설정 기본값 반환.
     *
     * @return array<string, mixed>
     */
    public function getConfigValues(): array
    {
        return [
            'enabled' => true,
            'sw_enabled' => true,
            'app_name' => '',
            'short_name' => '',
            'description' => '',
            'start_url' => '/',
            'display' => 'standalone',
            'orientation' => 'any',
            'theme_color' => '#ffffff',
            'theme_color_dark' => '#1e2939',
            'background_color' => '#ffffff',
            'icon_192_url' => '',
            'icon_512_url' => '',
            'icon_maskable_url' => '',
            'apple_touch_icon_url' => '',
            'cache_version' => 'v1',
            'offline_title' => '오프라인 상태입니다',
            'offline_message' => '인터넷 연결을 확인한 뒤 다시 시도해 주세요.',
        ];
    }
}
