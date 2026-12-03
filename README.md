# GSMOJ

> 학교 수업과 평가에 맞게 고친 온라인 저지(Online Judge)

GSMOJ는 오픈소스 온라인 저지 [HUSTOJ](https://github.com/zhblue/hustoj)를 바탕으로, 학교 운영에 맞게 한국어 화면, 사용자·관리자 UI, 수행평가 기능을 다듬은 프로젝트입니다.
학생은 문제를 풀고 코드를 제출해 바로 채점 결과를 받고, 교사와 관리자는 문제·대회·수행평가·사용자를 한 곳에서 관리합니다.

---

## 목차

- [주요 기능](#주요-기능)
- [기술 스택](#기술-스택)
- [저장소 구조](#저장소-구조)
- [설치와 설정](#설치와-설정)
- [배포](#배포)
- [기여 방법](#기여-방법)
- [한국어 용어](#한국어-용어)
- [라이선스](#라이선스)

---

## 주요 기능

### 학생(사용자)

| 기능 | 설명 |
|------|------|
| 문제 풀이 | 문제 목록을 카드형으로 보여 주고 분류·정렬 필터를 제공합니다. 편집기는 화면 아래에 고정되고 테마를 바꿀 수 있습니다. |
| 코스 | 관리자가 정한 순서대로 문제를 풀고 진행도를 확인합니다. |
| 채점 현황 | 테스트별 결과를 정답·오답·시간 초과·런타임 오류 배지로 보여 줍니다. 틀린 코드를 고쳐 바로 다시 제출할 수 있습니다. |
| 대회 | 대회 문제 풀이, 실시간 순위, 대회별 채점 현황을 제공합니다. |
| 순위·티어 | 사용자 이름 옆에 티어와 순위 배지를 표시합니다. |
| 로그인 | 일반 회원가입과 함께 DataGSM 학교 계정 로그인(OAuth)을 지원합니다. 한 계정은 마지막으로 로그인한 기기에서만 쓸 수 있습니다(관리자 제외). |

### 수행평가

- 대회와 별도로 **수행평가**를 만들고 반별 회차를 운영합니다.
- 문제별 배점을 정하고, 필요하면 학생별 점수를 직접 입력할 수 있습니다.
- 진행 중 화면 이탈, 붙여넣기, 복사 같은 **부정행위 의심 행동을 기록**하고, 교사가 모니터링 화면에서 확인합니다.
- 만든 사람이 점수를 공개하면 학생은 끝난 회차에서 자기 점수만 볼 수 있습니다.
- 수행평가 전용 문제는 5000번대 번호를 쓰고, 일반 문제 목록에는 보이지 않습니다.

### 관리자·교사

| 메뉴 | 주요 기능 |
|------|-----------|
| 공지 | 공지 등록·수정·목록 |
| 사용자 | 사용자 추가·가져오기, 반 지정, 계정 통합, 비밀번호 설정, 권한 관리 |
| 문제 | 문제 등록·수정, 채점 데이터 관리, 코스 관리, 문제 가져오기·내보내기 |
| 대회 | 대회 등록·수정, 로그인 IP 지정, 팀 계정 생성 |
| 수행평가 | 수행평가·회차 관리, 감지 기록, 모니터링 |
| 시스템 | 시스템 설정, 재채점, 접속자, 데이터베이스 백업, 순위 내보내기 |

- 관리자 첫 화면은 **서버 모니터링** 화면입니다.
- 문제·공지·대회 설명은 같은 **마크다운 편집기**로 씁니다. 굵게·기울임·밑줄·취소선·인라인 코드·스포일러 버튼과, 서식이 적용된 모습 그대로 편집하는 **서식 보기** 스위치가 있습니다.
- 교사(`teacher`) 권한은 자기가 만든 수행평가와 문제만 관리할 수 있습니다.

---

## 기술 스택

- **웹**: PHP, MySQL/MariaDB(PDO), jQuery, Semantic UI(`syzoj` 템플릿), Bootstrap(관리자 화면)
- **마크다운**: marked
- **채점기**: C/C++로 작성된 `judged`·`judge_client`, 유사도 검사기 `sim`
- **서버**: nginx + php-fpm, Ubuntu/Debian
- **배포**: GitHub Actions(SSH로 서버에서 `git pull`)

---

## 저장소 구조

저장소 루트는 서버의 채점기 홈 디렉터리(`/home/judge`)와 같습니다.

```text
gsmoj/
├── src/
│   ├── web/                 # 웹 루트(nginx root)
│   │   ├── admin/           # 관리자 화면
│   │   ├── include/         # 공통 PHP(DB, 세션, 로그인, 채점 결과 등)
│   │   ├── lang/            # 화면 문구 (ko.php)
│   │   └── template/syzoj/  # 사용자 화면 템플릿 (운영 중인 템플릿)
│   ├── core/                # 채점기 소스 (judged, judge_client, sim)
│   ├── install/             # 설치·백업·유지보수 스크립트
│   └── docker/              # 채점용 Docker 이미지 설정
├── etc/
│   └── judge.conf.example   # 채점기 설정 예시
├── docs/plans/              # 기능 설계 문서
├── .github/workflows/       # 배포 워크플로
└── AGENTS.md                # 작업 지침
```

> [!NOTE]
> 채점 데이터(`data/`), 실행 디렉터리(`run*/`), 로그, 실제 설정 파일(`etc/judge.conf`, `src/web/include/db_info.inc.php`)은 비밀값이 있거나 서버에서만 쓰므로 저장소에 올리지 않습니다.

---

## 설치와 설정

GSMOJ는 HUSTOJ와 같은 방식으로 설치합니다.

1. HUSTOJ 설치 스크립트로 서버에 기본 환경(nginx, php-fpm, DB, 채점기)을 설치합니다.
   운영체제별 스크립트는 [`src/install/`](src/install)에 있습니다. (예: `install-ubuntu*.sh`, `install-debian12.sh`)
2. 이 저장소를 채점기 홈 디렉터리(`/home/judge`)에 받습니다.
3. 웹 설정 파일을 만듭니다.

   ```bash
   cd /home/judge/src/web/include
   cp db_info.inc.php.example db_info.inc.php
   # DB 접속 정보와 OJ 설정을 수정합니다.
   ```

   기본값은 `OJ_NAME=GSMOJ`, `OJ_LANG=ko`, `OJ_TEMPLATE=syzoj`입니다.

4. 채점기 설정 파일을 만듭니다.

   ```bash
   cp /home/judge/etc/judge.conf.example /home/judge/etc/judge.conf
   ```

5. `db_info.inc.php`는 php-fpm(`www-data`)이 읽을 수 있도록 권한을 확인합니다.

설치 후에는 관리자 메뉴의 **시스템 > 시스템 설정**에서 대부분의 설정을 바꿀 수 있습니다. DB 접속 정보 같은 보호 항목은 서버에서 직접 수정합니다.

---

## 배포

```mermaid
flowchart LR
    A[작업 브랜치] -->|Pull Request| B[main 머지]
    B -->|GitHub Actions| C[서버에서 git pull]
    C --> D[운영 반영]
```

- `main`에 push(머지)되면 [`deploy.yml`](.github/workflows/deploy.yml)이 서버에 접속해 최신 코드를 받습니다.
- **`main`에 머지하는 순간 운영 서버에 반영**되므로, 항상 브랜치에서 작업하고 PR로 머지합니다.

> [!WARNING]
> 운영 서버에서 직접 코드를 고칠 때도 먼저 브랜치를 만들고 커밋·PR로 정리합니다.
> 커밋하지 않은 수정이 서버에 남아 있으면 `git pull`이 막혀 이후 배포가 되지 않습니다.

---

## 기여 방법

1. `main`을 최신으로 받은 뒤 작업 브랜치를 만듭니다.

   ```bash
   git switch main && git pull --ff-only
   git switch -c feat/작업-이름
   ```

2. 변경한 PHP 파일은 문법 검사를 합니다.

   ```bash
   php -l src/web/admin/settings.php
   ```

3. 커밋 메시지와 PR 제목은 `<type>(<scope>): <변경 결과>` 형식으로 씁니다.

   | type | 용도 |
   |------|------|
   | `feat` | 새 기능, 기존 기능·UI 동작 변경 |
   | `fix` | 오류, 깨진 화면 수정 |
   | `refactor` | 동작 변화 없는 코드 정리 |
   | `style` | 화면 서식·정렬 정리 |
   | `translate` | 한국어 문구·현지화 |
   | `docs` | 문서 |
   | `test` | 테스트·검증 스크립트 |
   | `ci` | 배포 워크플로 |
   | `chore` | 설정·데이터 등 기타 |

   예: `fix(submit): 제출 페이지의 CSRF 검증 오류 수정`

4. PR 본문에는 변경 목적, 수정 범위, 검증 결과를 적습니다.

자세한 작업 규칙은 [`AGENTS.md`](AGENTS.md)와 각 디렉터리의 `AGENTS.md`를 참고하세요.

---

## 한국어 용어

같은 의미의 메뉴와 버튼은 프로젝트 전체에서 같은 한국어를 씁니다.

| 영어 | 한국어 |
|------|--------|
| Problem | 문제 |
| Status | 채점 현황 |
| Ranklist | 순위 |
| Contest | 대회 |
| Submit | 제출 |
| Accepted | 정답 |
| Wrong Answer | 오답 |
| Compile Error | 컴파일 오류 |
| Runtime Error | 런타임 오류 |
| Time Limit Exceeded | 시간 초과 |
| Memory Limit Exceeded | 메모리 초과 |
| Administrator | 관리자 |

---

## 라이선스

이 프로젝트는 [HUSTOJ](https://github.com/zhblue/hustoj)를 기반으로 하며, HUSTOJ와 같은 **GNU GPL v2** 라이선스를 따릅니다. 전문은 [`src/web/gpl-2.0.txt`](src/web/gpl-2.0.txt)에 있습니다.
