# Changelog

All notable changes to this project will be documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/ko/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/lang/ko/).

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
