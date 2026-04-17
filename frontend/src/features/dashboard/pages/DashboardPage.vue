<script setup lang="ts">
import { useAuthStore } from '@/features/auth/stores/auth.store'

const auth = useAuthStore()

const cards = [
  { label: '今日の記事', value: '—', hint: '集計は Phase 7 以降' },
  { label: '登録ユーザー', value: '3', hint: 'admin / editor / viewer' },
  { label: 'カテゴリ', value: '0', hint: '未作成' },
]
</script>

<template>
  <section class="space-y-6">
    <header class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-800">ダッシュボード</h1>
        <p class="mt-1 text-sm text-slate-500">
          ようこそ、<span class="font-semibold">{{ auth.user?.name }}</span> さん（ロール: {{ auth.user?.role }}）
        </p>
      </div>
    </header>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <div
        v-for="c in cards"
        :key="c.label"
        class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200"
      >
        <dt class="text-sm font-medium text-slate-500">{{ c.label }}</dt>
        <dd class="mt-2 text-3xl font-bold text-brand-700">{{ c.value }}</dd>
        <p class="mt-1 text-xs text-slate-400">{{ c.hint }}</p>
      </div>
    </div>

    <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
      <h2 class="text-base font-semibold text-slate-800">次のステップ</h2>
      <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-slate-600">
        <li>ユーザー管理画面の CRUD 実装</li>
        <li>記事管理（Articles）コンテキストの実装</li>
        <li>OpenAPI 仕様の記述と型生成</li>
        <li>JWT リフレッシュと 401 インターセプタ強化</li>
      </ul>
    </div>
  </section>
</template>
