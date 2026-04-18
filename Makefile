SHELL := /bin/bash
DC    := docker compose

.PHONY: help init up down restart build rebuild logs ps \
        be-sh fe-sh db-sh redis-sh \
        scaffold-backend scaffold-frontend \
        be-install fe-install \
        migrate migrate-fresh seed \
        test test-be test-fe \
        lint lint-be lint-fe \
        format openapi-types \
        clean

help: ## コマンド一覧
	@awk 'BEGIN {FS = ":.*?## "} /^[a-zA-Z_-]+:.*?## / {printf "  \033[36m%-22s\033[0m %s\n", $$1, $$2}' $(MAKEFILE_LIST)

# ---- 初期化 ----
init: ## .env を雛形からコピー
	@[ -f .env ] || cp .env.example .env
	@[ -f backend/.env ] || cp backend/.env.example backend/.env
	@[ -f frontend/.env ] || cp frontend/.env.example frontend/.env
	@echo "✔ .env を作成しました。次: make up → make scaffold-backend → make scaffold-frontend"

# ---- Compose 基本 ----
up: ## 全コンテナ起動（detach）
	$(DC) up -d

down: ## 全コンテナ停止・削除（ボリュームは残す）
	$(DC) down

restart: ## 再起動
	$(DC) restart

build: ## イメージビルド
	$(DC) build

rebuild: ## キャッシュ無しで再ビルド
	$(DC) build --no-cache

logs: ## ログを追従
	$(DC) logs -f --tail=200

ps: ## 起動状況
	$(DC) ps

# ---- シェル ----
be-sh: ## backend コンテナに入る
	$(DC) exec backend bash

fe-sh: ## frontend コンテナに入る
	$(DC) exec frontend sh

db-sh: ## MySQL クライアント
	$(DC) exec mysql sh -c 'mysql -u$${MYSQL_USER:-takavel} -p$${MYSQL_PASSWORD:-takavel} $${MYSQL_DATABASE:-takavel}'

redis-sh: ## Redis CLI
	$(DC) exec redis redis-cli -a $${REDIS_PASSWORD:-redis}

# ---- scaffold（初回のみ） ----
scaffold-backend: ## Laravel プロジェクトを backend/ に生成
	@if [ -f backend/artisan ]; then \
		echo "backend/artisan が既に存在します。スキップ。"; \
	else \
		echo "Laravel をスキャフォールド..."; \
		docker run --rm -u $$(id -u):$$(id -g) -v $$(pwd)/backend:/app -w /app composer:2 \
			create-project laravel/laravel:^11.0 _scaffold --prefer-dist --no-interaction; \
		cp -an backend/_scaffold/. backend/; \
		rm -rf backend/_scaffold; \
		echo "✔ Laravel を backend/ に展開しました。"; \
	fi
	@[ -f backend/.env ] || cp backend/.env.example backend/.env

scaffold-frontend: ## Vite + Vue + TS プロジェクトを frontend/ に生成
	@if [ -f frontend/package.json ]; then \
		echo "frontend/package.json が既に存在します。スキップ。"; \
	else \
		echo "Vite(Vue+TS) をスキャフォールド..."; \
		docker run --rm -u $$(id -u):$$(id -g) -v $$(pwd)/frontend:/app -w /app node:22-bookworm-slim \
			sh -c 'npm create vite@latest _scaffold -- --template vue-ts --yes'; \
		cp -an frontend/_scaffold/. frontend/; \
		rm -rf frontend/_scaffold; \
		echo "✔ Vite+Vue+TS を frontend/ に展開しました。"; \
	fi
	@[ -f frontend/.env ] || cp frontend/.env.example frontend/.env

# ---- 依存 ----
be-install: ## composer install
	$(DC) exec backend composer install

fe-install: ## npm install
	$(DC) exec frontend npm install

# ---- Laravel ----
migrate: ## php artisan migrate
	$(DC) exec backend php artisan migrate

migrate-fresh: ## DB を drop して再マイグレ + seed
	$(DC) exec backend php artisan migrate:fresh --seed

seed: ## php artisan db:seed
	$(DC) exec backend php artisan db:seed

key: ## APP_KEY / JWT_SECRET 生成
	$(DC) exec backend php artisan key:generate
	$(DC) exec backend php artisan jwt:secret || true

# ---- テスト ----
test: test-be test-fe ## BE/FE テスト両方

test-be: ## Pest
	$(DC) exec backend ./vendor/bin/pest --colors=always

test-fe: ## Vitest
	$(DC) exec frontend npm run test -- --run

# ---- Lint / Format ----
lint: lint-be lint-fe ## BE/FE lint 両方

lint-be: ## Pint + Larastan
	$(DC) exec backend ./vendor/bin/pint --test
	$(DC) exec backend ./vendor/bin/phpstan analyse --memory-limit=1G

lint-fe: ## ESLint + vue-tsc
	$(DC) exec frontend npm run lint
	$(DC) exec frontend npm run typecheck

format: ## Pint + Prettier で自動整形
	$(DC) exec backend ./vendor/bin/pint
	$(DC) exec frontend npm run format

# ---- OpenAPI ----
openapi-lint: ## docs/openapi.yaml を Spectral で lint
	docker run --rm -e HOME=/tmp -u $$(id -u):$$(id -g) -v $$(pwd):/work -w /work node:22-bookworm-slim \
		sh -c 'npx --yes @stoplight/spectral-cli@6 lint docs/openapi.yaml'

openapi-types: ## OpenAPI → frontend/src/shared/api/types.gen.ts を再生成
	docker run --rm -e HOME=/tmp -u $$(id -u):$$(id -g) -v $$(pwd):/work -w /work node:22-bookworm-slim \
		sh -c 'npx --yes openapi-typescript@7 docs/openapi.yaml -o frontend/src/shared/api/types.gen.ts'
	@echo "✔ 型を再生成したよ〜"

# ---- クリーンアップ ----
clean: ## コンテナ・ボリューム削除（DB データも消える）
	$(DC) down -v
