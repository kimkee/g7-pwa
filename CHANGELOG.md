# Changelog

All notable changes to this project will be documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/ko/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/lang/ko/).

## [1.0.2] - 2027-01-01

### Added
- 라이트/다크 모드별 상단 테마 색상 분리 설정(`theme_color` 기본 `#ffffff`, `theme_color_dark` 기본 `#1e2939`)
- 초기 문서 `<head>` 에 `prefers-color-scheme` 기반 `theme-color` 메타 태그 2종 출력
- `<html data-g7-color-scheme>` 및 `.dark` 클래스 변화를 `MutationObserver` 로 감지해 사이트 내 테마 토글 시 모바일 상단바 색상 실시간 동기화

### Fixed
- 오프라인 화면 버튼 색상이 밝은 `theme_color`(`#ffffff` 등)일 때도 글자가 잘 보이도록 대비 색상 자동 선택

## [1.0.1] - 2027-01-01

### Fixed
- `composer.json` PSR-4 오토로드 선언(`Plugins\Kimkee\Pwa\`)을 추가해 훅 캐시(`bootstrap/cache/hooks.php`) 및 오토로드 캐시(`autoload-extensions.php`)에 리스너·서비스·컨트롤러가 정상 등록되도록 수정

## [1.0.0] - 2027-01-01

### Added
- 관리자 설정 화면(`plugin_settings`)에서 앱 이름, 짧은 이름, 설명, 시작 URL, 표시 모드, 화면 방향, 테마/배경색, 아이콘 URL, 캐시 버전, 오프라인 안내 문구를 설정하는 기능
- `core.shell.filter_head_tags` 훅을 통한 매니페스트, `theme-color`, `apple-touch-icon`, 모바일 웹 앱 메타 태그 자동 출력 (엄격 CSP 호환)
- `/plugins/kimkee-pwa/manifest.webmanifest` 동적 매니페스트 엔드포인트
- `/plugins/kimkee-pwa/sw.js` 안전한 서비스 워커 엔드포인트 (`Service-Worker-Allowed: /`, HTML/API/CSRF 비캐시, 정적 자산 캐시, 오프라인 폴백)
- `/plugins/kimkee-pwa/offline` 및 `/plugins/kimkee-pwa/offline.css` 오프라인 안내 화면 (인라인 스크립트/스타일 미사용)
- 기본 PNG 아이콘(`180x180`, `192x192`, `512x512`, `maskable 512x512`) 내장 및 서빙 라우트
- 비활성화 시 기존 서비스 워커 자동 해제 및 캐시 정리

## [1.0.6] - 2027-01-02
- 기타수정
