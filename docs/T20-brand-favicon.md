# T20 — Brand logo & favicon

## 출처

- Wordmark: `oksung.co` Wix 자산 `logo_edited3.jpg`
- Mark/favicon: 사이트 `rel=icon` 원본 800×800 JPG

## 파일

`wp-content/themes/oksung-child/assets/brand/`

- `oksung-logo.jpg` — 헤더 워드마크
- `oksung-mark.jpg` — 원본 마크
- `favicon.ico` / `favicon-16.png` / `favicon-32.png` / `favicon-192.png`
- `apple-touch-icon.png`

## 구현

- `wp_head`: favicon / apple-touch-icon link
- `generate_logo` + `generate_logo_attributes`: GP 헤더에 워드마크

## 검증

`tests/t20.sh` 8/8 PASS
