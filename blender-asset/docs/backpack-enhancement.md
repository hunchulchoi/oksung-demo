# Backpack Blender 보강 — 2026-09-18

## 실행 환경과 원본

- Blender 실행 파일: `/Applications/Blender.app/Contents/MacOS/Blender`
- 버전: Blender 5.2.2 LTS. 샌드박스 내부에서는 시작 시 SIGSEGV가 발생하여 정상 로컬 권한으로 실행했다.
- 원본 `backpack.glb`: 217,084 bytes, SHA-256 `404af15a4bc0a955d9d8133d16de7a4b900663f3a11f5364624ab8e7e9b6f68a`.
- RootNode 아래 Backpack 단일 메시, 7,896 원시 정점, 3,960 삼각형. 중복 면 경계를 용접해 분석하면 2,079 정점·20개 연결 부품. 재질은 DarkBrown/Brown/Gold, UV와 이미지 텍스처 없음.
- 기존 Backpack transform은 scale 100과 회전을 포함한다. apply transform, recenter, normalize size를 하지 않았다.
- Blender 좌표 기준 경계: X ±0.53360748, Y ±0.4018657, Z ±0.47529456. glTF Y-up 기준 크기: 약 1.067215 × 0.950589 × 0.803731 m.
- 출처는 기존 프로젝트 문서 `T24-3d-showroom.md`의 Quaternius CC0 표기를 따른다. 원저작권 출처를 새로 조사한 것은 아니다.

## 변경

- 몸체와 포켓에 약 3mm, 3-segment 베벨 및 부드러운 표면 음영. 원본의 큰 갈색 실루엣과 상단 덮개 유지.
- 덮개/스트랩: 갈색 가죽. 몸체/포켓: 높은 거칠기의 갈색 직조 원단. 원단·가죽은 비금속, 기존 금색 부자재는 금속성 황동으로 구분.
- 전면 덮개와 몸체에 표면 레이캐스트로 위치를 맞춘 155개 봉제 땀 추가. 기존 버클·스트랩 정점은 변형하지 않았다.
- Cycles로 2048×2048 BaseColor(sRGB), roughness/metallic(Non-Color), tangent normal(OpenGL +Y)을 실제 베이크.
- `textures/backpack-orm.png`: R=1(미차폐), G=roughness, B=metallic. AO를 베이크했다는 의미는 아니다.
- GLB에는 단일 PBR 재질과 이미지 3장을 내장. 최종 10,492 삼각형. .blend에는 비교용 스튜디오 카메라/조명이 있고, GLB에는 모델만 내보냈다.
- .blend에는 최종 베이크 텍스처가 패킹되어 있어 외부 PNG 없이 열 수 있다. 절차 재질 정의는 실행 스크립트에 남기며, 최종 모델은 baked 재질 사용. 원본부터 완전히 재현할 수 있는 스크립트 제공.

## 산출물과 실행

- `backpack-enhanced.blend`, `backpack-enhanced.glb`
- `renders/comparison.png`: 왼쪽 원본 / 오른쪽 보강, 위 전면 / 아래 후면
- `renders/before.png`, `after.png`: 같은 카메라·조명·컬러 관리의 전면 비교
- `renders/roundtrip.png`: 내보낸 GLB를 다시 가져와 렌더한 결과
- `renders/before-rear.png`, `after-rear.png`: 후면 확인
- `docs/original-structure.json`, `docs/validation.json`: 구조 및 수치 검증

```bash
/Applications/Blender.app/Contents/MacOS/Blender -b -t 6 --python scripts/enhance_backpack.py
/Applications/Blender.app/Contents/MacOS/Blender -b -t 6 --python scripts/verify_views.py
python3 -m unittest discover -s tests -v
```

`enhance_backpack.py`는 내부에서 원본 검사와 before 렌더부터 수행한다. 출력 파일은 재실행 시 덮어쓴다. 원본은 읽기만 한다. 원본 검사만 필요하면 `scripts/inspect_model.py`를 Blender로 실행한다. 실행 스크립트 기준으로 경로를 찾으므로 현재 작업 디렉터리에 의존하지 않는다.

## 검증 및 리뷰

- 산출물 계약 테스트를 먼저 작성하고 파일 미존재로 실패하는 것을 확인한 뒤 구현. 최종 4개 테스트 통과.
- 원본 해시 일치. 내보낸 GLB의 최대 경계 오차 `8.94e-8 m`, 기존 스트랩·버클 정점의 최대 최근접 오차 `1.49e-7 m`.
- 원점 차이 0m, 분해한 quaternion 회전 차이 0rad(Blender float 정밀도 기준), 상대 스케일 차이 `7.63e-8`.
- 원본의 scale 100 때문에 원시 행렬 항목은 약 `1.69e-5` 오차. 물리 좌표·분해 transform을 기준으로 검증한다.
- GLB 내장 이미지·PBR 슬롯 검사. 실제 GLB 재가져오기와 렌더 수행. 검증 보고서는 최종 GLB SHA-256에 연결되어 오래된 보고서 사용을 검출한다.
- agy·Cursor에는 파일 접근 없는 일반 디자인 자문을 요청해 반영. 파일 기반 Cursor 위임은 자동 승인 검토가 외부 전송 가능성으로 차단했다. 코드/형상/PBR/테스트 검수는 로컬 컨텍스트의 3개 에이전트로 수행했다.
- 리뷰 지적 두 건(스케일을 고려하지 않은 행렬 허용치, 최종 산출물 해시 연결 누락)을 수정했다. 독립 검사 스크립트의 출력 디렉터리 생성도 보완했다.
- 공고 페이지에는 3D 뷰어가 제외 범위로 기록되어 있다. 이번 작업은 사용자의 명시적 추가 요청에 따른 모델 산출물이며 공고 필수 기능 완료를 의미하지 않는다.

## 한계

- 실제 운영 웹 쇼룸에서 기존 6개 마커의 화면상 위치·겹침, 모바일 성능은 검증하지 않았다. 좌표계·크기와 부자재 위치의 수치 보존을 확인했으며 기존 사이트 모델은 교체하지 않았다.
- 웹 glTF PBR용 텍스처 연결·내장 및 Blender 재가져오기는 검증했으나 브라우저 GPU 렌더는 미검증. 웹 환경맵/노출에 따라 색과 반사가 달라질 수 있다.
- AO는 별도 베이크하지 않았다. 봉제선은 전면 위주이며 후면에 새 봉제선을 추가하지 않았다.
- 국소 베벨/음영 보강으로 원본 실루엣을 보존한다. 전면 리토폴로지나 고밀도 조각 수준의 곡면 재모델링은 하지 않았다.

## 웹 배포용 경량 버전

용량 피드백에 따라 `backpack-web.glb`를 별도로 추가했다. 웹에는 이 파일 사용을 권장한다.

| 버전 | 용량 | 용도 |
| --- | ---: | --- |
| backpack-enhanced.glb | 7,448,708 bytes | 고품질 보관·확대 확인 |
| backpack-web.glb | 1,389,776 bytes | 웹 쇼룸 배포 후보 |

- 약 81.34% 감소. BaseColor는 1024px JPEG(quality 85), tangent normal은 1024px PNG, roughness/metallic은 512px PNG.
- normal 축소 후 벡터를 다시 정규화했다. 색상 맵만 손실 압축을 적용하고 데이터 맵은 PNG로 유지했다.
- GLB 내부의 이미지 bufferView만 교체했다. 기존 메시/인덱스/노멀/UV/탄젠트 이진 데이터, 노드 transform, accessor와 scene은 변경하지 않았다. 테스트에서 양 파일의 실제 데이터 동일성을 직접 대조한다.
- 고품질 .blend/.glb SHA-256 보존 확인. Draco·KTX2 등 별도 로더 확장을 요구하지 않는다.
- 실제 내보낸 파일을 Blender에 다시 가져와 `renders/web.png`로 렌더하고 육안 확인했다. 7개 테스트 통과. `docs/web-validation.json`에 크기·해시·좌표 검증 수치를 남겼다.
- 아주 가까이 확대하면 2K 버전보다 원단·가죽의 미세 질감이 줄어든다. 실제 브라우저/모바일 GPU 성능은 미검증이다. 기존 운영 사이트 모델은 자동 교체하지 않았다.
- 이는 디자인 변경 없이 텍스처 해상도와 인코딩만 바꾸는 경량화 작업으로, 프로젝트 지침의 간단한 개발 검수 예외를 적용했다.

```bash
/Applications/Blender.app/Contents/MacOS/Blender -b -t 6 --python scripts/optimize_web.py
python3 -m unittest discover -s tests -v
```
