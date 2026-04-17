FROM node:22-bookworm-slim

ENV NODE_ENV=development

RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        curl \
        ca-certificates \
    && rm -rf /var/lib/apt/lists/* \
    && corepack enable

WORKDIR /app

EXPOSE 5173
