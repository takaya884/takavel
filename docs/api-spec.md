# takavel API 設計書

バージョン: v1
最終更新: 2026-04-18

本書は takavel プロジェクトの REST API 仕様を定める。CLAUDE.md §8（REST API 設計方針）および §10（データモデル）に準拠する。

---

## 1. 共通事項

### 1.1 エンドポイント

| 項目 | 値 |
|---|---|
| Base URL (本番) | `https://api.example.com/api/v1` |
| Base URL (開発) | `http://localhost:8000/api/v1` |
| プロトコル | HTTPS（本番必須） |
| フォーマット | JSON (UTF-8) |
| 文字エンコーディング | UTF-8 |
| 日時フォーマット | ISO 8601 + UTC（例: `2026-04-18T12:00:00Z`） |
| 命名規約 | リクエスト/レスポンス共に snake_case |
| ID | BIGINT UNSIGNED のオートインクリメント（JSON では数値） |

### 1.2 認証

- 方式: **JWT Bearer Token**
- ヘッダ: `Authorization: Bearer <access_token>`
- Cookie は使用しない（CSRF 非対応・別オリジン構成）

```
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9....
```

### 1.3 共通リクエストヘッダ

| ヘッダ | 必須 | 内容 |
|---|---|---|
| `Accept` | ○ | `application/json` |
| `Content-Type` | POST/PUT/PATCH 時 ○ | `application/json` |
| `Authorization` | 認証必須 API で ○ | `Bearer <token>` |
| `Idempotency-Key` | 任意 | 冪等化したい POST で UUID を付与 |
| `X-Request-Id` | 任意 | クライアント側トレース用 |

### 1.4 共通レスポンスヘッダ

| ヘッダ | 内容 |
|---|---|
| `Content-Type` | `application/json; charset=utf-8` |
| `X-Request-Id` | サーバ生成（クライアント指定があれば踏襲） |
| `X-RateLimit-Limit` | 単位時間あたりの許容回数 |
| `X-RateLimit-Remaining` | 残回数 |
| `Retry-After` | 429 時に推奨再試行秒 |

### 1.5 成功レスポンス形式

**単一リソース**

```json
{
  "data": {
    "id": 1,
    "name": "Taro"
  }
}
```

**コレクション（ページング）**

```json
{
  "data": [ { "...": "..." } ],
  "meta": {
    "page": 1,
    "per_page": 20,
    "total": 123,
    "total_pages": 7
  },
  "links": {
    "self":  "https://api.example.com/api/v1/users?page=1",
    "next":  "https://api.example.com/api/v1/users?page=2",
    "prev":  null,
    "first": "https://api.example.com/api/v1/users?page=1",
    "last":  "https://api.example.com/api/v1/users?page=7"
  }
}
```

**作成成功（201）**
- `Location: /api/v1/<resource>/<id>` をレスポンスヘッダに付与
- Body は作成されたリソース

**削除成功（204）**
- Body なし

### 1.6 エラーレスポンス形式（RFC 7807 準拠）

```json
{
  "type": "https://api.example.com/errors/validation",
  "title": "Validation Failed",
  "status": 422,
  "detail": "入力値に誤りがあります",
  "instance": "/api/v1/users",
  "trace_id": 1,
  "errors": {
    "email": ["形式が不正です", "既に使用されています"],
    "password": ["8 文字以上必須"]
  }
}
```

| フィールド | 内容 |
|---|---|
| `type` | エラー種別 URI（下記カタログ参照） |
| `title` | 短い説明 |
| `status` | HTTP ステータスコード |
| `detail` | 人間向け詳細（多言語化対象） |
| `instance` | 発生したリクエストパス |
| `trace_id` | ログ追跡用 ID（サポート問い合わせ時に利用） |
| `errors` | バリデーションエラー詳細（422 のみ） |

### 1.7 エラーカタログ

| HTTP | `type` | 発生条件 |
|---|---|---|
| 400 | `errors/bad-request` | JSON 構文不正、必須ヘッダ欠落 |
| 401 | `errors/unauthenticated` | トークン未提示・不正・期限切れ |
| 401 | `errors/token-expired` | アクセストークン期限切れ（リフレッシュ誘導） |
| 403 | `errors/forbidden` | 認可失敗 |
| 404 | `errors/not-found` | リソース不在 |
| 409 | `errors/conflict` | 一意制約違反、状態遷移不可 |
| 415 | `errors/unsupported-media-type` | `Content-Type` が JSON 以外 |
| 422 | `errors/validation` | バリデーション失敗 |
| 429 | `errors/rate-limited` | レート制限超過 |
| 500 | `errors/internal` | 予期せぬサーバエラー |
| 503 | `errors/unavailable` | メンテナンス・依存サービス障害 |

### 1.8 ページング / 検索 / ソート

| クエリ | 例 | 内容 |
|---|---|---|
| `page` | `1` | 1 始まり、default `1` |
| `per_page` | `20` | default `20`、最大 `100` |
| `sort` | `-created_at,name` | カンマ区切り、`-` 接頭辞で降順 |
| `filter[xxx]` | `filter[status]=published` | 各リソースで許容キーを定義 |
| `q` | `キーワード` | 全文検索（対応 API のみ） |

### 1.9 バージョニング

- URL パスで `/api/v1`
- 非互換変更時に `/api/v2` を並走、旧版は最低 6 ヶ月サポート
- **互換のある拡張**（新フィールド追加・新エンドポイント追加）はマイナー扱いでバージョン据え置き

### 1.10 レート制限

| スコープ | 既定値 |
|---|---|
| 認証前（IP 単位） | 60 req/min |
| 認証後（ユーザ単位） | 300 req/min |
| `/auth/login` | 10 req/min（IP 単位） |
| `/auth/register` | 5 req/min（IP 単位） |

超過時は `429 Too Many Requests` + `Retry-After` を返す。

### 1.11 CORS

- `Access-Control-Allow-Origin`: `https://app.example.com`（ワイルドカード不可）
- `Access-Control-Allow-Methods`: `GET, POST, PUT, PATCH, DELETE, OPTIONS`
- `Access-Control-Allow-Headers`: `Authorization, Content-Type, X-Request-Id, Idempotency-Key`
- `Access-Control-Max-Age`: `600`
- プレフライト (`OPTIONS`) は 204 を返す

### 1.12 認可（ロール権限マトリクス）

| リソース | Action | viewer | editor | admin |
|---|---|---|---|---|
| users | list/get/create/update/delete | × | × | ○ |
| categories | list/get | ○ | ○ | ○ |
| categories | create/update/delete | × | × | ○ |
| articles | list (published のみ) | ○ | — | — |
| articles | list (全件) | × | ○(自分+published) | ○ |
| articles | get (published) | ○ | ○ | ○ |
| articles | get (draft/archived) | × | ○(自分のみ) | ○ |
| articles | create | × | ○ | ○ |
| articles | update/delete | × | ○(自分のみ) | ○ |
| activity_logs | list/get | × | ○(自分のみ) | ○(全件) |
| auth/me, profile | GET/PATCH（自分） | ○ | ○ | ○ |

---

## 2. データスキーマ

### 2.1 `User`

```json
{
  "id": 1,
  "name": "山田太郎",
  "email": "taro@example.com",
  "role": "editor",
  "email_verified_at": "2026-04-18T12:00:00Z",
  "created_at": "2026-04-18T12:00:00Z",
  "updated_at": "2026-04-18T12:00:00Z"
}
```

| フィールド | 型 | 制約 |
|---|---|---|
| id | integer | PK（BIGINT UNSIGNED） |
| name | string | 1-100 |
| email | string | RFC 5322、ユニーク |
| role | enum | `admin` / `editor` / `viewer` |
| email_verified_at | ISO8601 \| null | |
| created_at / updated_at | ISO8601 | |

※ `password` はレスポンスに含めない

### 2.2 `Category`

```json
{
  "id": 3,
  "name": "技術",
  "slug": "tech",
  "description": "プログラミング全般",
  "articles_count": 12,
  "created_at": "2026-04-18T12:00:00Z",
  "updated_at": "2026-04-18T12:00:00Z"
}
```

| フィールド | 型 | 制約 |
|---|---|---|
| id | integer | PK |
| name | string | 1-100 |
| slug | string | 1-120、`^[a-z0-9-]+$`、ユニーク |
| description | string \| null | 最大 2000 |
| articles_count | integer | 一覧/詳細で集計（任意） |

### 2.3 `Article`

```json
{
  "id": 42,
  "title": "はじめての DDD",
  "slug": "first-ddd",
  "body": "# はじめに\n...",
  "status": "published",
  "published_at": "2026-04-18T12:00:00Z",
  "author": { "id": 1, "name": "山田太郎", "role": "editor" },
  "category": { "id": 3, "name": "技術", "slug": "tech" },
  "created_at": "2026-04-18T12:00:00Z",
  "updated_at": "2026-04-18T12:00:00Z"
}
```

| フィールド | 型 | 制約 |
|---|---|---|
| id | integer | PK |
| title | string | 1-200 |
| slug | string | 1-220、`^[a-z0-9-]+$`、ユニーク（自動生成可） |
| body | string | Markdown、最大 100,000 |
| status | enum | `draft` / `published` / `archived` |
| published_at | ISO8601 \| null | `status=published` 時に自動セット |
| author | User (軽量) | 必須 |
| category | Category (軽量) \| null | |

### 2.4 `ActivityLog`

```json
{
  "id": 1001,
  "user": { "id": 1, "name": "山田太郎" },
  "action": "articles.created",
  "subject_type": "Article",
  "subject_id": 42,
  "context": { "title": "はじめての DDD" },
  "ip": "203.0.113.1",
  "user_agent": "Mozilla/5.0 ...",
  "created_at": "2026-04-18T12:00:00Z"
}
```

`action` の規約: `<resource>.<verb>`（例: `users.created`, `articles.updated`, `auth.login.succeeded`, `auth.login.failed`）

---

## 3. Auth

### 3.1 `POST /auth/register`

新規ユーザー自己登録。既定は `viewer` ロール。公開/招待制は運用で切替。

**Request**
```json
{
  "name": "山田太郎",
  "email": "taro@example.com",
  "password": "P@ssw0rd!xyz",
  "password_confirmation": "P@ssw0rd!xyz"
}
```

**Validation**
- `name`: required, 1-100
- `email`: required, email, unique
- `password`: required, min 8, 英大/小/数字/記号のうち 3 種以上

**201 Created**
```json
{
  "data": {
    "user": { "...User..." },
    "access_token": "eyJ...",
    "refresh_token": "eyJ...",
    "token_type": "Bearer",
    "expires_in": 900
  }
}
```

**4xx**
- 422: バリデーション失敗
- 409: `email` 重複（race condition 時）
- 429: レート制限

### 3.2 `POST /auth/login`

**Request**
```json
{ "email": "taro@example.com", "password": "P@ssw0rd!xyz" }
```

**200 OK**
```json
{
  "data": {
    "user": { "...User..." },
    "access_token": "eyJ...",
    "refresh_token": "eyJ...",
    "token_type": "Bearer",
    "expires_in": 900
  }
}
```

**4xx**
- 401: 認証失敗（**ユーザ存在有無を漏らさない**汎用メッセージ）
- 422: 入力不正
- 429: レート制限

### 3.3 `POST /auth/refresh`

**Request Header**: `Authorization: Bearer <refresh_token>`

**200 OK**
```json
{
  "data": {
    "access_token": "eyJ...",
    "refresh_token": "eyJ...",
    "token_type": "Bearer",
    "expires_in": 900
  }
}
```

- リフレッシュ成功時、古いアクセストークン/リフレッシュトークンはブラックリスト入り
- 401: 期限切れ or 無効

### 3.4 `POST /auth/logout`

**Request Header**: `Authorization: Bearer <access_token>`

**204 No Content**

- 現在のアクセストークンを即時ブラックリスト

### 3.5 `GET /auth/me`

**200 OK**
```json
{ "data": { "...User..." } }
```

### 3.6 `PATCH /auth/me`

自分のプロフィール更新（`name`, `email`, `password`）。`role` は変更不可。

**Request**
```json
{ "name": "新しい名前", "current_password": "...", "password": "..." }
```

**200 OK**
```json
{ "data": { "...User..." } }
```

- 422: バリデーション
- 401: `current_password` 不一致
- 409: `email` 重複

### 3.7 トークン仕様

| 種別 | 有効期限 | 用途 |
|---|---|---|
| access_token | 15 分 | API 呼出し |
| refresh_token | 14 日 | access_token の更新 |

- 署名: HS256（学習用初期値。後に RS256 検討）
- クレーム: `sub`(ユーザ ID, integer), `role`, `iat`, `exp`, `jti`, `type`(`access` / `refresh`)

---

## 4. Users（admin 専用）

### 4.1 `GET /users`

**Query**
| キー | 例 | 内容 |
|---|---|---|
| `page` | `1` | |
| `per_page` | `20` | |
| `q` | `taro` | name / email の部分一致 |
| `filter[role]` | `editor` | |
| `sort` | `-created_at` | `created_at` / `name` |

**200 OK**
```json
{
  "data": [ { "...User..." } ],
  "meta": { "page": 1, "per_page": 20, "total": 42, "total_pages": 3 },
  "links": { "self": "...", "next": "...", "prev": null, "first": "...", "last": "..." }
}
```

### 4.2 `POST /users`

**Request**
```json
{
  "name": "管理ユーザ",
  "email": "admin@example.com",
  "password": "P@ssw0rd!xyz",
  "role": "editor"
}
```

**201 Created** + `Location: /api/v1/users/{id}`
```json
{ "data": { "...User..." } }
```

- 422: バリデーション
- 409: email 重複
- 403: admin でない

### 4.3 `GET /users/{id}`

**200 OK**
```json
{ "data": { "...User..." } }
```
- 404: 不在

### 4.4 `PATCH /users/{id}`

部分更新。`password` は同時に `current_password` 不要（admin 操作のため）だが、自分自身を編集する場合は必要。

**Request**
```json
{ "name": "変更後", "role": "admin" }
```

- `id` がログイン中ユーザで `role` を変更する操作はブロック（自分で自分を admin 外すと孤立するため）→ 409

**200 OK**: 更新後 User

### 4.5 `PUT /users/{id}`

リソース全体の置換。`name` / `email` / `role` / `password` すべて必須。運用上は `PATCH` 推奨。

### 4.6 `DELETE /users/{id}`

ソフトデリート。

**204 No Content**
- 自分自身の削除は **403**（UI でもブロック）
- 最後の admin の削除も **409**（最低 1 人は admin を残す）

---

## 5. Categories

### 5.1 `GET /categories`

全ロール閲覧可。

**Query**: `page`, `per_page`, `q`（name の部分一致）, `sort`（`name` / `-created_at`）

**200 OK**: Category コレクション（`articles_count` 付き）

### 5.2 `POST /categories`（admin）

**Request**
```json
{ "name": "技術", "slug": "tech", "description": "..." }
```

- `slug` 省略時はサーバ側で `name` から自動生成（kebab-case 正規化 + 重複時にサフィックス）

**201 Created** + `Location`

- 409: `slug` 重複
- 422: バリデーション

### 5.3 `GET /categories/{id}`

**200 OK**: Category（`articles_count` 付き）

### 5.4 `PATCH /categories/{id}`（admin）

**Request**: 更新したいフィールドのみ

**200 OK**: 更新後 Category

- 409: `slug` 重複

### 5.5 `DELETE /categories/{id}`（admin）

**204 No Content**

- 紐づく記事の `category_id` は NULL 化（DB 側の FK `SET NULL`）
- Body に警告情報は含めない（削除前は UI 側で `articles_count` 表示）

---

## 6. Articles

### 6.1 `GET /articles`

**Query**
| キー | 例 | 内容 |
|---|---|---|
| `page` / `per_page` | | |
| `q` | `DDD` | title / body 部分一致 |
| `filter[status]` | `published` | viewer には無視される（常に published） |
| `filter[category_id]` | `3` | integer |
| `filter[author_id]` | `1` | integer |
| `sort` | `-published_at`, `-created_at`, `title` | |

**ロール別の見え方**
- `viewer`: `status=published` のみ
- `editor`: `status=published` + 自分が author の全記事
- `admin`: 全件

**200 OK**: Article コレクション

### 6.2 `POST /articles`（editor / admin）

**Request**
```json
{
  "title": "はじめての DDD",
  "slug": "first-ddd",
  "category_id": 1,
  "body": "# はじめに\n...",
  "status": "draft"
}
```

- `slug` 省略で title から自動生成
- `status=published` で送った場合、`published_at` は現在時刻をサーバが付与
- author は認証ユーザから自動設定（リクエストで指定不可）

**201 Created** + `Location`

- 422: バリデーション
- 409: `slug` 重複
- 403: viewer

### 6.3 `GET /articles/{id}`

**200 OK**: Article

- 404: 不在、または viewer が draft/archived にアクセス

### 6.4 `PATCH /articles/{id}`

- `editor`: 自分の記事のみ
- `admin`: 全件

**Request**: 変更フィールドのみ

**200 OK**: 更新後 Article

- 状態遷移
  - `draft → published`: `published_at` をサーバ時刻で設定
  - `published → archived`: `published_at` は保持
  - `archived → draft`: `published_at` を null 化
- 409: 不正な状態遷移（必要に応じて追加）

### 6.5 `DELETE /articles/{id}`

ソフトデリート。

**204 No Content**

- `editor`: 自分の記事のみ、他は 403
- 404: 不在

---

## 7. Activity Logs

書き込み API は公開しない（バックで UseCase 実行時に自動記録）。

### 7.1 `GET /activity-logs`

**Query**
| キー | 例 | 内容 |
|---|---|---|
| `page` / `per_page` | | |
| `filter[action]` | `articles.created` | 完全一致（複数時はカンマ区切り） |
| `filter[user_id]` | `1` | integer、admin のみ有効 |
| `filter[subject_type]` | `Article` | |
| `filter[from]` | ISO8601 | `created_at >= from` |
| `filter[to]` | ISO8601 | `created_at <  to` |
| `sort` | `-created_at` | default |

**ロール別**
- `admin`: 全件
- `editor`: `user_id = me.id` に固定（クエリで他ユーザ指定しても無視）
- `viewer`: 403

**200 OK**: ActivityLog コレクション

### 7.2 `GET /activity-logs/{id}`

**200 OK**: ActivityLog

- 403: `editor` が他人のログを要求
- 404: 不在

---

## 8. ヘルスチェック

### 8.1 `GET /up`

Laravel 11 標準のヘルスチェック。認証不要。

**200 OK**: 固定の HTML/JSON（ステータス確認のみ）

### 8.2 `GET /health`（任意で追加）

```json
{
  "status": "ok",
  "checks": {
    "db": "ok",
    "redis": "ok"
  },
  "version": "1.0.0",
  "time": "2026-04-18T12:00:00Z"
}
```

- 503 を返す場合: 依存サービス失敗時

---

## 9. OpenAPI / 生成

- `docs/openapi.yaml` にスキーマファーストで正を置く（予定）
- CI で Laravel の `route:list` 出力と突合し、差分があれば失敗
- フロントは `openapi-typescript docs/openapi.yaml -o frontend/src/shared/api/types.gen.ts` で型生成

---

## 10. 変更履歴

| 日付 | 版 | 変更点 |
|---|---|---|
| 2026-04-18 | v1.0 初版 | Auth / Users / Categories / Articles / ActivityLogs を定義 |
