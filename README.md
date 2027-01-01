# PWA 앱 설정 플러그인 (`kimkee-pwa`)

그누보드7(7.2.2+) 사이트를 홈 화면에 설치 가능한 **PWA(Progressive Web App)** 로 설정하는 플러그인입니다.
`public/` 이나 코어 파일을 수정하지 않고, 플러그인 ZIP 업로드만으로 바로 사용할 수 있습니다. (푸시 알림 제외)

## 설치 방법

1. 관리자 페이지 > **플러그인 관리** > **파일로 설치**
2. `kimkee-pwa-1.0.0.zip` 업로드
3. 공식 서명이 없는 직접 제작 플러그인이므로 **미서명 확인** 창이 뜨면 **미서명으로 계속** 선택
4. 설치된 **PWA 앱 설정** 플러그인을 **활성화**
5. **설정** 버튼을 눌러 앱 이름, 짧은 이름, 테마 색상, 아이콘 URL 등을 조정

## 제공 엔드포인트

- `/plugins/kimkee-pwa/manifest.webmanifest` — 관리자 설정이 실시간 반영되는 웹 앱 매니페스트
- `/plugins/kimkee-pwa/sw.js` — `Service-Worker-Allowed: /` 헤더로 루트 스코프에 등록되는 서비스 워커
- `/plugins/kimkee-pwa/offline` — 오프라인 상태에서 페이지 이동 시 표시되는 안내 화면
- `/plugins/kimkee-pwa/icons/{180|192|512|maskable-512}.png` — 내장 기본 아이콘

## 안전 설계

- **HTML 문서 / `/api/*` / `/admin*` / CSRF·세션 응답은 캐시하지 않습니다.**
- 엄격 CSP(`script-src 'self'`, `style-src 'self'`) 환경에서도 동작하도록 인라인 스크립트·인라인 스타일을 쓰지 않습니다.
- PWA 또는 서비스 워커를 끄면 브라우저에 등록된 기존 서비스 워커와 캐시를 자동으로 해제합니다.
