# takavel

Laravel (DDD) × Vue 3 SPA の学習プロジェクト。詳細設計は [`CLAUDE.md`](./CLAUDE.md)、API 仕様は [`docs/api-spec.md`](./docs/api-spec.md) を参照。

## 前提

- Docker Desktop (または Docker Engine + Compose v2)
- GNU Make

## クイックスタート

```bash
# 1. 環境変数の雛形をコピー
make init

# 2. コンテナをビルド＆起動
make build
make up

# 3. 初回のみ: Laravel / Vite をスキャフォールド
make scaffold-backend
make scaffold-frontend

# 4. 依存インストール & 初期セットアップ
make be-install
make key            # APP_KEY / JWT_SECRET 生成
make migrate-fresh  # マイグレ + seed

# 5. 動作確認
#   - API  : http://localhost:8000
#   - App  : http://localhost:5173
#   - Mail : http://localhost:8025 (Mailpit UI)
```

## 主要コマンド

| コマンド | 内容 |
|---|---|
| `make help` | 全コマンド一覧 |
| `make up` / `make down` | コンテナ起動/停止 |
| `make be-sh` / `make fe-sh` | 各コンテナに入る |
| `make db-sh` / `make redis-sh` | DB / Redis の CLI |
| `make migrate` / `make migrate-fresh` | マイグレーション |
| `make test` | BE/FE テスト実行 |
| `make lint` / `make format` | Lint / 整形 |
| `make clean` | コンテナ + ボリューム削除 |

## ポート一覧

| サービス | ホスト側 | 内部 |
|---|---|---|
| Nginx (Laravel API) | 8000 | 80 |
| Vite dev (Vue) | 5173 | 5173 |
| MySQL 8 | 3306 | 3306 |
| Redis 7 | 6379 | 6379 |
| Mailpit SMTP | 1025 | 1025 |
| Mailpit UI | 8025 | 8025 |

`.env` で上書き可能。
