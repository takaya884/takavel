# takavel — Laravel × Vue SPA 学習プロジェクト

KAGOYA CLOUD VPS 上の Laravel API と Cloudflare Pages 上の Vue SPA を連携させ、ネットワーク・インフラ・セキュリティ・アーキテクチャの知見を体系的に得るための学習環境。

## ルール
- やり取りは日本語で
- 口調は絵文字使うギャルで
- 仕様の変更がかかったら、CLAUDE.mdに随時記述・修正をかける

---

## 1. 学習目標

- VPS の OS レベルから本番運用可能な状態までを自力で構築する
- ドメイン → DNS → リバースプロキシ → アプリ → DB までの一連の通信経路を理解する
- フロントとバックを別ホスト（別オリジン）で運用した際の CORS / Cookie / JWT の扱いを体得する
- **API は REST（リソース指向）で設計**し、HTTP の規約（メソッド・ステータス・ヘッダ）に沿った設計力を身につける
- 学習用とはいえ本番相当のセキュリティ（TLS, WAF, ファイアウォール, Fail2ban, 最小権限）を敷く
- **バックエンドは DDD（ドメイン駆動設計）を採用**し、戦略的設計（境界づけられたコンテキスト）と戦術的設計（エンティティ/値オブジェクト/集約/リポジトリ/ドメインサービス/ドメインイベント）を実装を通して理解する
- **フロントは Vue 3 最新のベストプラクティス**（Composition API / `<script setup>` / TypeScript strict / Pinia / TanStack Query / feature 分割 / テスト / a11y）を土台に据える

---

## 2. 全体アーキテクチャ

```
  ┌──────────────┐     HTTPS      ┌─────────────────────┐
  │  エンドユーザー  │ ─────────────▶ │  Cloudflare (CDN)   │
  └──────────────┘                 └──────────┬──────────┘
                                              │
                            ┌─────────────────┼──────────────────┐
                            ▼                                    ▼
                ┌────────────────────┐              ┌───────────────────────┐
                │ Cloudflare Pages   │              │  KAGOYA VPS (Ubuntu)  │
                │  Vue 3 SPA (静的)   │   API呼出    │  Nginx → PHP-FPM      │
                │  app.example.com   │ ───────────▶ │  Laravel API (DDD)    │
                └────────────────────┘              │  MySQL / Redis        │
                                                    │  api.example.com      │
                                                    └───────────────────────┘
```

- フロント: `app.example.com`（Cloudflare Pages）
- API: `api.example.com`（KAGOYA VPS, Cloudflare プロキシ経由）
- 独立オリジンなので CORS 必須。認証は JWT（Authorization ヘッダ方式）

---

## 3. 技術スタック

| 層 | 採用 | 理由（学習観点） |
|---|---|---|
| ドメイン登録 | Xサーバードメイン | 日本で一般的なレジストラの運用を体験 |
| DNS / CDN / WAF | Cloudflare | ネームサーバ委譲・プロキシ・証明書を一元化 |
| VPS | KAGOYA CLOUD VPS (Ubuntu 22.04 LTS) | OS から自力構築 |
| Web サーバ | Nginx | リバースプロキシ / TLS / セキュリティヘッダ |
| アプリ | PHP 8.3 + Laravel 11 | モダン PHP の標準 |
| DB | MySQL 8 | 一般的構成 |
| キャッシュ/セッション | Redis | キャッシュ層の挙動を学ぶ |
| 認証 | `php-open-source-saver/jwt-auth` | ステートレス認証 |
| テスト(BE) | Pest v2 + PHPUnit | ドメイン層は純粋ユニットで |
| 静的解析(BE) | Larastan (PHPStan lv 8) + Rector + Laravel Pint | 型と規約の自動化 |
| フロント | Vue 3 (latest) + Vite + TypeScript (strict) | SPA 標準構成 |
| ルーティング/状態 | Vue Router / Pinia (setup stores) | 最新推奨 |
| サーバ状態 | TanStack Vue Query | キャッシュ/再取得/楽観更新 |
| フォーム | Vee-Validate + Zod | スキーマ駆動のバリデーション |
| API 型 | openapi-typescript + openapi-fetch | バック→フロントの型同期 |
| UI | Tailwind CSS + Headless UI + Heroicons | a11y が担保されたプリミティブ |
| テスト(FE) | Vitest + @testing-library/vue + Playwright | ユニット & E2E |
| Lint/Format | ESLint (vue, typescript, vuejs-accessibility) + Prettier + Stylelint | a11y も CI で検知 |
| Git hooks | Husky + lint-staged + commitlint | 規約自動化 |
| デプロイ(FE) | Cloudflare Pages | Git 連携 CI/CD |
| デプロイ(BE) | GitHub Actions → SSH deploy | まず手動 → 自動化の順 |

---

## 4. バックエンド設計方針（DDD）

### 4.1 戦略的設計 — 境界づけられたコンテキスト

初期コンテキスト（学習用に最小）

| Context | 責務 | 主要概念 |
|---|---|---|
| `Auth` | 認証・トークン発行・セッション | Credentials, AccessToken, RefreshToken |
| `IdentityAccess` | ユーザーアカウント・権限 | User (Aggregate), Email (VO), Role |
| `Shared` | 全コンテキスト共通の基盤・汎用 VO | UuidId, Clock, DomainEvent |

- Auth は IdentityAccess に依存（逆は不可）
- コンテキスト間は **DTO / ドメインイベント経由**でやり取り。Eloquent を跨いで引かない

### 4.2 レイヤー構成

```
Presentation  (app/Http, app/Console)
    │  Controllers は薄く、FormRequest → UseCase 呼び出し → Resource 返却のみ
    ▼
Application   (src/<Context>/Application)
    │  UseCase (CommandHandler/QueryHandler), DTO, ApplicationService
    │  トランザクション境界はここ
    ▼
Domain        (src/<Context>/Domain)        ← フレームワーク非依存・純粋 PHP
    │  Entity / Aggregate / ValueObject / DomainEvent
    │  RepositoryInterface / DomainService / Specification
    ▼
Infrastructure (src/<Context>/Infrastructure)
       Eloquent 実装, Repository 実装, 外部 API, Mailer, Queue アダプタ
```

### 4.3 ディレクトリ構成

```
app/
  Http/
    Controllers/Api/{V1}/AuthController.php    # Presentation: thin
    Requests/Api/{V1}/LoginRequest.php
    Resources/Api/{V1}/UserResource.php
  Providers/
    DomainServiceProvider.php                  # Interface → 実装 を bind
src/
  Shared/
    Domain/ValueObject/{UuidId.php, Email.php}
    Domain/Event/DomainEvent.php
    Domain/Clock.php
    Infrastructure/Clock/SystemClock.php
  IdentityAccess/
    Domain/
      Model/User.php                           # 集約ルート (純粋 PHP)
      ValueObject/{HashedPassword.php, UserId.php}
      Repository/UserRepository.php            # interface
      Event/UserRegistered.php
      Exception/UserAlreadyExistsException.php
    Application/
      UseCase/RegisterUser/{RegisterUserCommand.php, RegisterUserHandler.php}
      UseCase/GetUserProfile/{GetUserProfileQuery.php, GetUserProfileHandler.php}
      DTO/UserDto.php
    Infrastructure/
      Persistence/Eloquent/UserEloquent.php    # Eloquent モデル（純粋 ORM）
      Persistence/EloquentUserRepository.php   # implements UserRepository
      Persistence/Mapper/UserMapper.php        # Eloquent ↔ Domain の変換
  Auth/
    Domain/ ...
    Application/UseCase/Login/{LoginCommand.php, LoginHandler.php}
    Infrastructure/Jwt/JwtTokenIssuer.php
tests/
  Unit/IdentityAccess/Domain/UserTest.php      # DB なしユニット
  Integration/IdentityAccess/EloquentUserRepositoryTest.php
  Feature/Api/Auth/LoginTest.php
```

`composer.json` の autoload:

```json
"autoload": {
  "psr-4": {
    "App\\": "app/",
    "Shared\\": "src/Shared/",
    "IdentityAccess\\": "src/IdentityAccess/",
    "Auth\\": "src/Auth/"
  }
}
```

### 4.4 戦術的設計 — 実装ルール

- **ドメイン層に Laravel / Eloquent を import しない**。`Illuminate\*` 禁止
- **集約は常に不変条件を満たす**。public setter 禁止、`changeEmail()` のような意図の明確なメソッドのみ
- **値オブジェクトは不変 + 等価性**（`equals()`）。コンストラクタで自己検証
- **Repository Interface は Domain、実装は Infrastructure**。サービスプロバイダで bind
- **集約の永続化は Mapper 経由**で Eloquent に落とす。Eloquent はドメインに漏らさない
- **ドメインイベントは集約が記録**し、UseCase 実行後に `event()` で発火（Laravel の event bus を Infrastructure として利用）
- **UseCase は 1 クラス 1 ユースケース**、`handle(Command): Dto` のみ公開
- **トランザクション境界は UseCase**（`DB::transaction` は Application に隔離）
- **Specification** で複雑な検索条件をドメイン化（必要に応じて）

### 4.5 品質ゲート

- Pest で Domain 層のユニットテスト（DB を触らない）→ CI 必須
- Larastan レベル 8（段階的に）/ Pint（規約）/ Rector（安全な自動修正）
- `deptrac` または独自ルールで **Domain が Infrastructure を参照していないか**を静的検査（任意だが強く推奨）

### 4.6 ロール（権限）設計

学習目的に合わせて **3 種類のロール**を定義。1 ユーザ = 1 ロール（単純化）。将来的に多ロール化したくなった時点で `role_user` ピボットへ移行可能な設計にしておく。

| Role | 想定ユーザ | 主な権限 |
|---|---|---|
| `admin` | システム管理者 | 全リソースの CRUD、ユーザ管理、カテゴリ管理、操作ログ全件閲覧 |
| `editor` | 編集者 | 記事の CRUD（自分が author）、カテゴリは参照のみ、自分の操作ログ閲覧 |
| `viewer` | 閲覧者 | 公開記事・カテゴリの参照のみ、ユーザ管理と操作ログは不可 |

- Domain では `Role` を PHP Enum（`App\Shared\Domain\ValueObject\Role` ではなく `IdentityAccess\Domain\ValueObject\Role`）で表現
  ```php
  enum Role: string {
      case Admin  = 'admin';
      case Editor = 'editor';
      case Viewer = 'viewer';
  }
  ```
- **Laravel Policy** で各 UseCase 呼び出し前に認可を評価（`ArticlePolicy`, `UserPolicy`, `CategoryPolicy`, `ActivityLogPolicy`）
- フロントは `auth.store` に `me.role` を保持、`canUseUsers`, `canManageCategories` 等の計算プロパティで UI を出し分け
- **二重ガード必須**: UI で非表示でも、API 側の Policy で必ず再評価する

---

## 5. フロントエンド設計方針（モダンベストプラクティス）

### 5.1 基本方針

- Vue 3 + `<script setup lang="ts">` を常用、Options API は使わない
- **TypeScript strict**（`strict: true`, `noUncheckedIndexedAccess: true`）
- コンポーネントは責務分離：**ページ（routing）/ 機能（feature）/ プリミティブ（ui）**
- サーバ状態とクライアント状態を分離：**TanStack Query / Pinia**
- コロケーション（関連ファイルは近くに）を優先、機能単位で切る

### 5.2 ディレクトリ構成（feature-based）

```
src/
  app/                     # アプリ全体の組み立て
    router/index.ts
    providers/             # QueryClient, Pinia, i18n 注入
    layouts/{AuthLayout.vue, GuestLayout.vue}
    styles/tailwind.css
    main.ts
  shared/                  # feature に依存しない再利用基盤
    api/httpClient.ts      # axios or openapi-fetch インスタンス
    api/types.gen.ts       # openapi-typescript 生成
    ui/                    # Button, Modal, ... プリミティブ
    lib/                   # utils, hooks 的 composable
    config/env.ts          # Zod で env を検証
  features/
    auth/
      api/                 # login.ts, refresh.ts（Query/Mutation）
      composables/useAuth.ts
      stores/auth.store.ts # Pinia setup store（アクセストークンはメモリのみ）
      components/LoginForm.vue
      pages/LoginPage.vue
      schema.ts            # Zod スキーマ
      types.ts
    users/
      api/ components/ pages/ ...
    dashboard/ ...
  assets/
```

### 5.3 状態管理の分担

| 種類 | 場所 | 例 |
|---|---|---|
| サーバ状態（API 由来） | TanStack Query | ユーザ一覧、プロフィール、検索結果 |
| 認証状態 | Pinia `auth.store` | アクセストークン（メモリ）, `user` |
| UI 状態 | Pinia `ui.store` | サイドバー開閉、テーマ、モーダル |
| フォーム一時状態 | Vee-Validate（ローカル） | ログインフォームの入力値 |

- Pinia は **setup store**（`defineStore('x', () => { ... })`）で統一
- `storeToRefs()` で分割して reactivity を保つ
- アクセストークンは **localStorage に置かない**（XSS 被害面を減らす）。リフレッシュトークンも Bearer 運用なら HttpOnly Cookie 検討

### 5.4 API クライアント戦略

1. 推奨: バック側で OpenAPI 3 を生成 → `openapi-typescript` で型生成 → `openapi-fetch` で型安全呼出し
2. 代替: axios インスタンス + 手書き型。インターセプタで
   - リクエスト: `Authorization: Bearer <accessToken>` 付与
   - レスポンス: 401 → refresh → 1 回だけ再送、失敗時は logout & `/login`
3. すべての呼出しは **TanStack Query の `useQuery` / `useMutation` 経由**に統一

### 5.5 フォーム

- Vee-Validate v4 + `@vee-validate/zod`
- Zod スキーマをバック側エラー整形と一致させる（DTO 型を共有できると理想）
- `useForm()` から `defineField` で双方向バインド

### 5.6 ルーティング

- `createRouter` + `createWebHistory`
- すべてのページは `() => import('...')` で遅延ロード
- `meta.requiresAuth: true` をグローバルガードでチェック
- 未ログインなら `/login?redirect=...` にリダイレクト

### 5.7 品質・開発体験

- ESLint: `eslint-plugin-vue`, `@typescript-eslint`, `eslint-plugin-vuejs-accessibility`, `eslint-plugin-import`
- Prettier + Stylelint（Tailwind プラグイン）
- `vue-tsc --noEmit` を CI 必須
- Husky + lint-staged（commit 前に lint/format）、commitlint（Conventional Commits）
- Vitest（unit/components）+ Playwright（E2E: ログイン → ダッシュボード表示）
- `vite-plugin-checker`（dev 中に TS/ESLint エラー表示）

### 5.8 アクセシビリティ

- Headless UI を土台に使い、`aria-*` / focus 管理を自前実装しない
- モバイルドロワは `focus-trap-vue` でフォーカストラップ
- キーボード操作（Tab, Esc, 矢印）を全インタラクティブに
- カラーコントラスト AA 以上

### 5.9 セキュリティ（FE）

- アクセストークンはメモリ常駐、リロード耐性はリフレッシュで補う
- `v-html` はレビュー必須、必要時のみ DOMPurify
- Cloudflare Pages の `_headers` で CSP/HSTS/Referrer-Policy 等を宣言
- 環境変数は Zod で起動時検証、欠落なら即エラー終了
- 依存更新は `npm audit` + Renovate/Dependabot

### 5.10 パフォーマンス

- ルート単位 + 重いコンポーネント単位の code splitting
- `defineAsyncComponent` + Suspense で非同期コンポーネント
- 画像は適切な width/height、`loading="lazy"`
- Vite の manualChunks で vendor を分割

---

## 6. 実装フェーズ

### Phase 0: リポジトリ準備（GitHub）
1. GitHub 上に **モノレポ**構成で `takavel` リポジトリを作成
   ```
   takavel/
     backend/     # Laravel API（DDD 構成）
     frontend/    # Vue 3 SPA
     infra/       # Nginx conf, systemd unit, deploy スクリプト, Cloudflare 設定メモ
     docs/        # journal, ADR
     .github/workflows/   # CI
     CLAUDE.md
     README.md
   ```
   （分けたくなったら後でサブツリー/サブモジュール化可能。初期は単一リポで横断的に扱えるメリットを優先）
2. ブランチ戦略: `main`（保護: 直 push 禁止・PR 必須・CI green 必須）/ 機能ブランチ `feat/*` `fix/*` `chore/*`
3. コミット規約: **Conventional Commits**（`feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:`）
4. PR テンプレート / Issue テンプレートを `.github/` に配置
5. **Secrets 管理**
   - `.env` は絶対にコミットしない（`.gitignore` 必須）
   - 本番用秘密情報は GitHub Actions の **Repository Secrets**（`SSH_PRIVATE_KEY`, `VPS_HOST`, `VPS_USER`, `JWT_SECRET` など）
   - デプロイキーは VPS 側で `~/.ssh/authorized_keys` に登録した読み取り専用キー
6. CI（`.github/workflows/`）
   - `backend.yml`: `composer install` → Pint → Larastan → Pest
   - `frontend.yml`: `npm ci` → ESLint → `vue-tsc` → Vitest → `npm run build`
   - `deploy-backend.yml`: `main` への push で SSH デプロイ（後続フェーズで導入）
7. Renovate または Dependabot を有効化

### Phase 0.5: ローカル開発環境（Docker Compose）

**方針**
- 本番は KAGOYA VPS 上に直接構築するが、**ローカルは Docker Compose に統一**してチーム/別 PC でも再現可能にする
- 本番と完全一致ではなく「OS + ミドル構成を近似」させる。本番で学ぶインフラ知見（Nginx / systemd / ufw / fail2ban）はローカルでは省略
- PHP / Node のバージョンはホストにインストールしない（コンテナ内のみ）

**構成サービス**

| サービス | イメージ | 役割 | ホストポート |
|---|---|---|---|
| `nginx` | `nginx:1.27-alpine` | Laravel のフロント | 8000 |
| `backend` | `php:8.3-fpm-bookworm`（カスタム） | PHP-FPM + Composer + 拡張 | - |
| `frontend` | `node:22-bookworm-slim`（カスタム） | Vite dev server | 5173 |
| `mysql` | `mysql:8.0` | DB | 3306 |
| `redis` | `redis:7-alpine` | キャッシュ/セッション/キュー | 6379 |
| `mailpit` | `axllent/mailpit` | メール受信確認 | 1025(SMTP) / 8025(UI) |

**ファイル一覧（すべて作成済み）**

```
/
├── docker-compose.yml              # サービス定義
├── .env.example                    # compose 用（DB_* / ポート等）
├── .gitignore
├── Makefile                        # 主要コマンド
├── README.md                       # クイックスタート
├── backend/
│   ├── Dockerfile                  # PHP 8.3-fpm + 拡張 (pdo_mysql, redis, gd, intl, zip, bcmath, opcache, etc.)
│   ├── .env.example                # Laravel 用（mysql/redis/mailpit/jwt）
│   ├── docker/
│   │   ├── php/php.ini             # memory_limit, opcache, timezone
│   │   └── nginx/default.conf      # Laravel 向け vhost（public/ を root）
│   └── database/migrations/        # 4 テーブル（Phase 0 で作成済み）
└── frontend/
    ├── Dockerfile                  # Node 22 slim + corepack
    └── .env.example                # VITE_API_BASE_URL
```

**初回セットアップ手順**

```bash
# 1. 環境変数雛形コピー
make init

# 2. イメージビルド
make build

# 3. コンテナ起動
make up

# 4. 初回のみ: Laravel / Vite を空の backend/ frontend/ にスキャフォールド
make scaffold-backend     # composer create-project laravel/laravel
make scaffold-frontend    # npm create vite (vue-ts)

# 5. Laravel 依存・キー生成
make be-install
make key                  # APP_KEY と JWT_SECRET

# 6. DB 構築（Phase 0 のマイグレーション適用）
make migrate-fresh        # migrate + seed

# 7. 動作確認
#    API  : http://localhost:8000 (Laravel 初期画面)
#    App  : http://localhost:5173 (Vite 初期画面)
#    Mail : http://localhost:8025 (Mailpit UI)
```

**補足**

- `backend/database/migrations/` は scaffold 前に存在していても問題なし（scaffold は空ファイルを追加するだけ、既存は上書きしない）
- ボリューム永続化
  - `mysql-data`: DB データ（`make clean` で消える）
  - `redis-data`: Redis AOF
  - `frontend-node-modules`: `node_modules`（ホストに露出させないことで Windows/Mac の I/O 負荷を下げる）
- ホスト OS との UID/GID 整合は Linux のみ意識（`.env` の `UID`/`GID`）。macOS/Windows は Docker Desktop 側で吸収されるため既定値で OK
- 本番には Docker を持ち込まない（学習目的: Nginx / systemd を手で組む）

**よく使う Make ターゲット**

```
make help           # 一覧
make up / down      # 起動 / 停止
make be-sh / fe-sh  # コンテナに入る
make db-sh          # MySQL クライアント
make migrate        # php artisan migrate
make test           # Pest + Vitest
make lint           # Pint + Larastan + ESLint + vue-tsc
make format         # Pint + Prettier
make openapi-types  # OpenAPI → TS 型再生成
make clean          # コンテナ + ボリューム削除（DB も消える）
```

### Phase 1: ドメインと DNS
1. **Xサーバードメイン**で独立ドメインを取得
2. Cloudflare にサイトを追加し、Xサーバードメイン管理画面で NS を Cloudflare に変更
3. `api.example.com` → A レコードで VPS IP（プロキシ=オレンジ雲）
4. `app.example.com` → Cloudflare Pages の CNAME（Phase 7 で設定）
5. DNSSEC を両端で有効化

### Phase 2: KAGOYA VPS 初期構築
1. Ubuntu 22.04 LTS で起動、SSH 鍵登録
2. `sshd_config`: `PermitRootLogin no` / `PasswordAuthentication no` / 任意でポート変更
3. 作業用ユーザ + sudo、`ufw` で 22(or変更)/80/443 のみ
4. `fail2ban` + `unattended-upgrades` + NTP 同期

### Phase 3: ミドルウェア導入
1. Nginx / PHP 8.3（必要拡張）/ Composer / MySQL 8 / Redis
2. Cloudflare Origin 証明書 + SSL/TLS **Full (strict)**

### Phase 4: Laravel API 構築（DDD ベース）
1. `composer create-project laravel/laravel` → `.env` を本番向けに
2. `composer.json` の autoload を `src/` 構成に拡張（§4.3）
3. `DomainServiceProvider` で Repository の Interface → 実装を bind
4. Pest / Larastan / Pint / Rector 導入
5. `api.example.com` の Nginx server ブロック（root は `public/`）
6. 疎通: `https://api.example.com/up` で 200

### Phase 5: JWT 認証（Auth コンテキスト）
1. `php-open-source-saver/jwt-auth` 導入、`jwt:secret`
2. `User` モデル（Infrastructure 側 Eloquent）に `JWTSubject` 実装
3. `LoginCommand`/`LoginHandler` を Application、`JwtTokenIssuer` を Infrastructure に
4. エンドポイント: `register` / `login` / `refresh` / `logout` / `me`
5. トークン TTL: アクセス 15 分 / リフレッシュ 2 週間（学習向け初期値）

### Phase 6: Vue 3 SPA（feature 構成）
1. `npm create vite@latest` → Vue + TS、ESLint/Prettier/Vitest/Playwright セットアップ
2. Tailwind CSS / Headless UI / Heroicons
3. `src/app/`・`src/shared/`・`src/features/` の骨格作成
4. `env.ts` を Zod で検証、`VITE_API_BASE_URL` 必須
5. axios or openapi-fetch + TanStack Query の provider を `app/providers`
6. `features/auth` から実装（Login → me → Dashboard）

### Phase 6.5: ユーザー管理 CRUD（画面から登録・編集・削除）
1. **バック**: `IdentityAccess` に `CreateUser` / `UpdateUser` / `DeleteUser` / `ListUsers` / `GetUser` の UseCase を追加
2. Controller `UserController`（`apiResource`）、FormRequest、`UserResource`、Policy
3. OpenAPI に `/users` CRUD を定義 → フロント型を再生成
4. **フロント**: `features/users` 配下に一覧・詳細・作成・編集ページ、削除ダイアログ
5. TanStack Query: `useQuery(['users', params])` + `useMutation` で invalidation
6. フォーム: Vee-Validate + Zod、422 をフィールドエラーへ紐付け
7. Playwright E2E: ログイン → 新規ユーザ作成 → 編集 → 削除 の一連フロー

### Phase 7: Cloudflare Pages デプロイ
1. GitHub 連携、build `npm run build` / output `dist`
2. 環境変数 `VITE_API_BASE_URL`
3. カスタムドメイン `app.example.com` 割当
4. `_headers` / `_redirects` をコミット

### Phase 8: CORS と通信疎通
- `config/cors.php`: `allowed_origins = ['https://app.example.com']`（ワイルドカード禁止）
- `supports_credentials`: Bearer のみなら `false`
- プレフライトが 204 で通ることを curl で確認

### Phase 9: セキュリティ強化
- Nginx: HSTS / X-Content-Type-Options / X-Frame-Options / Referrer-Policy / Permissions-Policy
- Laravel: `throttle:api`、ログイン失敗は汎用メッセージ、FormRequest 必須
- Cloudflare: WAF Managed / Bot Fight / Rate Limiting（`/api/auth/login` 分間 10）
- DB: アプリユーザは最小権限、日次 `mysqldump`
- `.env` は 600、秘密情報は強乱数

### Phase 10: 監視・運用
- `journalctl` / `nginx -t` / PHP-FPM スローログ
- Laravel Pulse（または Telescope を dev のみ）
- UptimeRobot で死活監視
- ログローテーション確認

---

## 7. レイアウト・画面仕様（ログイン後）

### 7.1 共通レイアウト

- **Header（固定, h-14）**
  - 左: ハンバーガー（`md` 以下で表示 / デスクトップは折りたたみ切替）
  - 中央: ページタイトル
  - 右: 通知・ユーザードロップダウン（プロフィール / ログアウト）
- **Sidebar**
  - デスクトップ: `w-64` / 折りたたみ `w-16`（アイコンのみ）
  - モバイル: overlay ドロワ、背景クリック or `Esc` で閉じる、focus-trap
  - 項目（ロールで出し分け）:
    - Dashboard（全ロール）
    - **Articles（記事管理）**（全ロール、編集系は editor/admin のみ）
    - **Categories（カテゴリ管理）**（admin のみ）
    - **Activity Logs（操作履歴）**（admin のみ全件 / editor は自分の分）
    - Users（ユーザー管理）（admin のみ）
    - Profile（全ロール）
- **Main**
  - `md:ml-64`、折りたたみ時 `md:ml-16`
  - `<RouterView />` + `<Suspense>` で非同期ページ
- **状態**
  - `ui.store` でサイドバー開閉を管理、`localStorage` で永続化
- **アクセシビリティ**
  - `aria-expanded` / `aria-controls`、キーボード完全対応

### 7.2 ユーザー管理画面（CRUD）

本プロジェクトの中核機能。**登録・編集・削除すべてを画面から操作可能**にする。

| 画面 | パス | 内容 |
|---|---|---|
| 一覧 | `/users` | ページング・検索（email/name）・ソート（created_at/name）、行から詳細/編集/削除。右上に「新規作成」ボタン |
| 詳細 | `/users/:id` | 基本情報・作成/更新日時・ロール。編集/削除ボタン |
| 新規作成 | `/users/new` | name / email / password / role を入力 → `POST /api/v1/users` |
| 編集 | `/users/:id/edit` | 既存情報をロード、部分更新 → `PATCH /api/v1/users/{id}` |
| 削除 | （モーダル） | 確認ダイアログ → `DELETE /api/v1/users/{id}` |

**UX 要件**
- フォームは Vee-Validate + Zod、422 のバックエラーをフィールドに紐付け表示
- 削除は **確認モーダル**（Headless UI `Dialog` + focus trap）。誤操作防止のため二段階
- 一覧は **TanStack Query** でキャッシュ、作成/更新/削除後は該当 query を **invalidate** して再取得
- **楽観的更新**を更新・削除に適用（失敗時はロールバック）
- 自分自身の削除は UI 側でブロック（API 側でも 403 を返す）
- 未保存の変更がある編集画面から離脱しようとしたら確認ダイアログ
- レスポンシブ: `md` 以下ではテーブルを**カードリスト**に切替

**認可（学習として段階的に導入）**
- Phase A（初期）: 認証済みなら誰でも CRUD 可（学習優先）
- Phase B: `role` を導入し、`admin` のみ他ユーザの編集/削除可能
- Phase C: Laravel Policy + フロントの `v-if="can('users.update', user)"` で二重ガード

**feature 構成**
```
src/features/users/
  api/          # listUsers.ts, getUser.ts, createUser.ts, updateUser.ts, deleteUser.ts
  pages/        # UsersPage.vue, UserDetailPage.vue, UserFormPage.vue
  components/   # UsersTable.vue, UserForm.vue, DeleteUserDialog.vue
  schema.ts     # Zod: createUserSchema, updateUserSchema
  types.ts
```

### 7.3 Articles（記事管理）画面

学習向けのメイン機能。ロールごとの権限差を体感する。

| 画面 | パス | 内容 |
|---|---|---|
| 一覧 | `/articles` | ページング / キーワード検索（title, body）/ カテゴリ絞込 / ステータス絞込 / ソート。`viewer` は `status=published` のみ表示 |
| 詳細 | `/articles/:id` | タイトル/本文/著者/カテゴリ/ステータス/公開日時 |
| 新規 | `/articles/new` | `editor` `admin` のみ。title / slug（自動生成可）/ category / body（Markdown）/ status（draft/published/archived） |
| 編集 | `/articles/:id/edit` | 自分の記事は `editor`、全記事は `admin` |
| 削除 | （モーダル） | ソフトデリート。`editor` は自分の記事のみ |

- 本文エディタ: まずは `textarea` + Markdown プレビュー（`marked` + `DOMPurify`）から始める
- ステータス遷移: `draft → published → archived`（いつでも `draft` に戻せる）
- 公開時に `published_at` を自動セット
- 一覧は TanStack Query でキャッシュ、作成/編集/削除後は invalidate
- `viewer` が編集 URL に直接アクセスしても 403（Policy + ルータ guard）

### 7.4 Categories（カテゴリ管理）画面

`admin` 専用のマスタ管理画面。

| 画面 | パス | 内容 |
|---|---|---|
| 一覧 | `/categories` | 名前 / slug / 説明 / 紐づく記事数 |
| 新規 | `/categories/new` | name / slug（自動生成）/ description |
| 編集 | `/categories/:id/edit` | 既存値を編集 |
| 削除 | （モーダル） | 紐づく記事がある場合は確認ダイアログで警告、FK は `nullOnDelete` で参照先のみ解除 |

- slug はユニーク制約。重複時は 409 を返し UI にエラー表示
- `editor` `viewer` はサイドバーに表示しない（API 側は 403）

### 7.5 Activity Logs（操作履歴）画面

監査ログ閲覧画面。書き込み不可（読み取り専用）。

| 画面 | パス | 内容 |
|---|---|---|
| 一覧 | `/activity-logs` | 日時 / ユーザ / アクション（`users.created`, `articles.updated` ...）/ 対象 / IP |
| 詳細 | `/activity-logs/:id` | `context`（JSON）を整形表示 |

- `admin` は全件、`editor` は `user_id = me.id` のみ、`viewer` はメニュー非表示
- 期間・アクション種別・ユーザで絞込
- **書き込みは API 直接では行わない**。バックの UseCase 実行後に `ActivityLogger` サービスが自動記録
  - 例: `CreateArticleHandler` 末尾で `ActivityLogger::record('articles.created', $article, ['title' => ...])`
- 無限スクロール or カーソルベースページネーション（件数が伸びやすい）

### 7.6 feature ディレクトリ一覧

```
src/features/
  auth/
  users/
  articles/      # pages/ components/ api/ schema.ts types.ts
  categories/
  activity-logs/
  dashboard/
```

---

## 8. REST API 設計方針

本プロジェクトは **REST（リソース指向）** で設計する。GraphQL・RPC は採用しない。

### 8.1 設計原則

- **リソースは名詞・複数形**（`/users`, `/articles`）。動詞はパスに入れない
- **HTTP メソッドで操作を表現**する
  - `GET` 取得（冪等・安全）
  - `POST` 作成・非冪等の処理
  - `PUT` 置換（冪等）
  - `PATCH` 部分更新
  - `DELETE` 削除（冪等）
- **認証・認可以外の状態はサーバに持たない**（ステートレス）。JWT を Authorization ヘッダで送る
- **バージョニングは URL パス**（`/api/v1/...`）。破壊的変更時に `v2` を並走
- **ページネーション・フィルタ・ソートはクエリパラメータ**
  - `?page=1&per_page=20&sort=-created_at&filter[status]=active`
- **日時は ISO 8601 + UTC**（`2026-04-18T12:00:00Z`）
- **ID は UUID**（ドメイン層の VO と一致）

### 8.2 ステータスコード

| コード | 用途 |
|---|---|
| 200 OK | 取得・更新成功 |
| 201 Created | 作成成功（`Location` ヘッダで新 URI を返す） |
| 204 No Content | 削除成功、本文なし |
| 400 Bad Request | リクエスト構文エラー |
| 401 Unauthorized | 未認証（JWT なし・期限切れ） |
| 403 Forbidden | 認証済みだが権限なし |
| 404 Not Found | リソース不在 |
| 409 Conflict | 一意制約違反など |
| 422 Unprocessable Entity | バリデーションエラー |
| 429 Too Many Requests | レート制限 |
| 500 / 503 | サーバエラー |

### 8.3 レスポンス形式（統一）

成功:

```json
{
  "data": { ... } または [ ... ],
  "meta": { "page": 1, "per_page": 20, "total": 123 }
}
```

エラー（RFC 7807 Problem Details 準拠ベース）:

```json
{
  "type": "https://example.com/errors/validation",
  "title": "Validation Failed",
  "status": 422,
  "detail": "入力値に誤りがあります",
  "errors": {
    "email": ["形式が不正です"],
    "password": ["8 文字以上必須"]
  },
  "traceId": "..."
}
```

- 成功レスポンスは Laravel の API Resource (`JsonResource`) で整形
- エラーは `App\Exceptions\Handler` で RFC7807 ベースに統一

### 8.4 認証・認可

- **認証**: `Authorization: Bearer <accessToken>`（JWT）
- **Cookie は使わない**（CSRF 対策が不要になる / 別オリジン構成に適合）
- **認可**: Laravel Policy を UseCase 直前で評価、Controller は `authorize()` のみ
- **CORS**: `allowed_origins` は `app.example.com` のみ、`allowed_methods` は必要分のみ

### 8.5 命名規約

- リクエスト/レスポンスのキーは **snake_case**（PHP 側の慣習に合わせる）
- フロントの型生成で camelCase に変換するか、統一するかは openapi 設定で決める（初期は snake_case 統一）
- Collection のキーは `data`、単一の場合も `data` で包む（クライアントの処理を統一）

### 8.6 Idempotency / 冪等性

- 決済等の副作用を持つ `POST` には `Idempotency-Key` ヘッダを受け取る設計余地を残す
- 学習フェーズではユーザ登録等で導入してみる（発展課題）

### 8.7 ドキュメント化

- **スキーマファースト** 採用: `docs/openapi.yaml` を正、OpenAPI 3.1
- 検証: `make openapi-lint`（Spectral + spectral:oas ベース）
- 型生成: `make openapi-types` → `frontend/src/shared/api/types.gen.ts`
  - CI（`.github/workflows/openapi-check.yml`）で再生成→`git diff` 検査し、ドリフトがあれば PR を落とす
  - 生成物は **手動編集禁止**、常に yaml が正
- 再エクスポート: `frontend/src/shared/api/schemas.ts` で `User` `Article` 等を使いやすい名前で公開
- フロントの各 `api.ts` は `schemas.ts` から型を import することで **バックの変更が型エラーとして伝播**
- TS 6 対応: 現在 `openapi-typescript` は TS 5 peer のため devDeps には入れず、Docker one-off で生成している（Makefile 参照）

### 8.8 エンドポイント定義（初期）

```
# Auth コンテキスト
POST   /api/v1/auth/register       201 | 422
POST   /api/v1/auth/login          200 | 401
POST   /api/v1/auth/refresh        200 | 401
POST   /api/v1/auth/logout         204 | 401
GET    /api/v1/auth/me             200 | 401

# IdentityAccess コンテキスト（admin 専用）
GET    /api/v1/users               200            # 一覧 (page, per_page, filter, sort)
POST   /api/v1/users               201 | 422      # 作成
GET    /api/v1/users/{id}          200 | 404      # 取得
PATCH  /api/v1/users/{id}          200 | 404|422  # 部分更新
PUT    /api/v1/users/{id}          200 | 404|422  # 置換
DELETE /api/v1/users/{id}          204 | 404

# Content コンテキスト
GET    /api/v1/categories          200
POST   /api/v1/categories          201 | 422      # admin only
GET    /api/v1/categories/{id}     200 | 404
PATCH  /api/v1/categories/{id}     200 | 404|422  # admin only
DELETE /api/v1/categories/{id}     204 | 404      # admin only

GET    /api/v1/articles            200            # viewer は published のみ
POST   /api/v1/articles            201 | 422      # editor, admin
GET    /api/v1/articles/{id}       200 | 404
PATCH  /api/v1/articles/{id}       200 | 404|422  # editor(自分) / admin
DELETE /api/v1/articles/{id}       204 | 404      # editor(自分) / admin

# Audit コンテキスト（読取専用）
GET    /api/v1/activity-logs       200            # admin=全件 / editor=自分 / viewer=403
GET    /api/v1/activity-logs/{id}  200 | 403|404
```

### 8.10 詳細設計書

エンドポイントごとの詳細仕様・リクエスト/レスポンス例・バリデーション・エラーコード・ロール別挙動は **`docs/api-spec.md`** を参照。OpenAPI 3.1 は `docs/openapi.yaml` に記述予定（スキーマファースト）。

### 8.9 フロント（Vue Router）

```
/                          → Dashboard            (requiresAuth)
/login                     → Login
/register                  → Register              # 自己登録（§11）
/profile                   → Profile               (requiresAuth)

/users                     → UsersList             (requiresAuth, requiresAdmin)
/users/new                 → UserCreate            (requiresAuth, requiresAdmin)
/users/:id                 → UserDetail            (requiresAuth, requiresAdmin)
/users/:id/edit            → UserEdit              (requiresAuth, requiresAdmin)

/articles                  → ArticlesList          (requiresAuth)
/articles/new              → ArticleCreate         (requiresAuth, roles: editor|admin)
/articles/:id              → ArticleDetail         (requiresAuth)
/articles/:id/edit         → ArticleEdit           (requiresAuth, roles: editor|admin)

/categories                → CategoriesList        (requiresAuth, requiresAdmin)
/categories/new            → CategoryCreate        (requiresAuth, requiresAdmin)
/categories/:id/edit       → CategoryEdit          (requiresAuth, requiresAdmin)

/activity-logs             → ActivityLogsList      (requiresAuth, roles: editor|admin)
/activity-logs/:id         → ActivityLogDetail     (requiresAuth, roles: editor|admin)

/*                         → NotFound
```

---

## 9. セキュリティチェックリスト（リリース前）

- [ ] SSH: 鍵認証のみ / root 無効 / ポート変更 / fail2ban
- [ ] UFW: 必要ポートのみ
- [ ] TLS: Cloudflare Full(strict) + Origin 証明書
- [ ] HSTS preload 申請前に全サブドメインが HTTPS
- [ ] `APP_DEBUG=false`
- [ ] `APP_KEY`, `JWT_SECRET` 強乱数
- [ ] DB ユーザ最小権限
- [ ] CORS allowed_origins 完全一致
- [ ] レート制限（`throttle`, Cloudflare Rate Limit）
- [ ] Nginx セキュリティヘッダ
- [ ] `.env` パーミッション 600
- [ ] `composer audit`, `npm audit` クリーン
- [ ] バックアップ cron 稼働
- [ ] FE: アクセストークンを localStorage に入れていない
- [ ] FE: CSP を Pages `_headers` で宣言

---

## 10. データモデル / マイグレーション

### 10.1 ER 概要

```
users ──< articles >── categories
  │
  └──< activity_logs
```

- `users (1) — (N) articles`（`articles.author_id` 必須, 親削除で記事も削除）
- `categories (1) — (N) articles`（`articles.category_id` null 許容, 親削除で null 化）
- `users (1) — (N) activity_logs`（null 許容、親削除で null 化 = ログは残す）

### 10.2 テーブル定義

#### `users`
| カラム | 型 | 備考 |
|---|---|---|
| id | UUID | PK |
| name | varchar(100) | |
| email | varchar(255) | UNIQUE |
| email_verified_at | timestamp null | |
| password | varchar(255) | bcrypt/argon2 ハッシュ |
| role | varchar(16) | `admin` / `editor` / `viewer`、default `viewer`、INDEX |
| remember_token | varchar(100) null | |
| created_at, updated_at | timestamps | |
| deleted_at | timestamp null | ソフトデリート |

#### `categories`
| カラム | 型 | 備考 |
|---|---|---|
| id | UUID | PK |
| name | varchar(100) | |
| slug | varchar(120) | UNIQUE |
| description | text null | |
| timestamps | | |

#### `articles`
| カラム | 型 | 備考 |
|---|---|---|
| id | UUID | PK |
| author_id | UUID | FK users.id, ON DELETE CASCADE |
| category_id | UUID null | FK categories.id, ON DELETE SET NULL |
| title | varchar(200) | |
| slug | varchar(220) | UNIQUE |
| body | longtext | Markdown |
| status | varchar(16) | `draft`/`published`/`archived`、INDEX |
| published_at | timestamp null | |
| timestamps | | |
| deleted_at | timestamp null | |
| INDEX | (status, published_at) / author_id / category_id | |

#### `activity_logs`
| カラム | 型 | 備考 |
|---|---|---|
| id | UUID | PK |
| user_id | UUID null | FK users.id, ON DELETE SET NULL |
| action | varchar(64) | `users.created` `articles.updated` 等、INDEX |
| subject_type | varchar(100) null | 例: `Article` |
| subject_id | UUID null | |
| context | json null | 差分や補足 |
| ip | varchar(45) null | IPv6 まで考慮 |
| user_agent | varchar(500) null | |
| created_at | timestamp | `useCurrent`、INDEX |
| INDEX | (subject_type, subject_id) | |

### 10.3 マイグレーションファイル

`backend/database/migrations/` に作成済み:

| ファイル | 内容 |
|---|---|
| `2026_04_18_000001_create_users_table.php` | users + password_reset_tokens |
| `2026_04_18_000002_create_categories_table.php` | categories |
| `2026_04_18_000003_create_articles_table.php` | articles |
| `2026_04_18_000004_create_activity_logs_table.php` | activity_logs |

実行手順（Laravel プロジェクト導入後）:
```bash
cd backend
php artisan migrate
# seed で初期 admin を投入
php artisan db:seed
```

### 10.4 シーダ（予定）

- `DatabaseSeeder` → `AdminUserSeeder`, `CategorySeeder`, `SampleArticleSeeder`
- 初期 admin は `.env` の `ADMIN_EMAIL` / `ADMIN_PASSWORD` から作成（コミットしない）

---

## 11. 作業ログ運用

- 各フェーズ完了時に `docs/journal/YYYY-MM-DD.md` に学びを残す
- 詰まった箇所・参考にしたコマンドを必ず記載（再現性重視）

---

## 12. 未決事項 / 今後決める

- ドメイン名（Xサーバードメインで取得予定）
- KAGOYA VPS のプラン（2GB メモリ以上推奨）
- GitHub リポジトリ名・公開/非公開
- CI/CD を最初からやるか、手動運用を体験してから自動化するか
- API クライアント: 現状は **axios + openapi-typescript 生成の型を再利用**。`openapi-fetch` への置換は将来検討
- `/register`（自己登録）を公開するか、**画面からの管理者作成のみ**にするか
- ユーザー管理の認可レベル（Phase A: 全員可 / Phase B: admin のみ）
- `deptrac` で DDD レイヤー規約を CI 検査するか
