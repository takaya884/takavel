<script setup lang="ts">
import { computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { useAuthStore } from '@/features/auth/stores/auth.store'
import { listUsers } from '@/features/users/api/users.api'
import { listCategories } from '@/features/categories/api/categories.api'
import { listArticles } from '@/features/articles/api/articles.api'

const auth = useAuthStore()

const { data: articles } = useQuery({
  queryKey: ['dashboard', 'articles'] as const,
  queryFn: () => listArticles({ per_page: 1 }),
})

const { data: categories } = useQuery({
  queryKey: ['dashboard', 'categories'] as const,
  queryFn: () => listCategories({ per_page: 1 }),
})

const { data: users } = useQuery({
  queryKey: ['dashboard', 'users'] as const,
  queryFn: () => listUsers({ per_page: 1 }),
  enabled: computed(() => auth.role === 'admin'),
})

const cards = computed(() => [
  { label: '記事', value: articles.value?.meta.total ?? '—', hint: '全 status 含む' },
  { label: 'カテゴリ', value: categories.value?.meta.total ?? '—', hint: '' },
  auth.role === 'admin'
    ? { label: 'ユーザー', value: users.value?.meta.total ?? '—', hint: 'admin/editor/viewer' }
    : { label: 'ロール', value: auth.role ?? '—', hint: 'あなたの権限' },
])
</script>

<template>
  <section class="space-y-4 sm:space-y-6">
    <header>
      <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">ダッシュボード</h1>
      <p class="mt-1 text-sm text-slate-500">
        ようこそ、<span class="font-semibold">{{ auth.user?.name }}</span> さん
        <span class="whitespace-nowrap">（ロール: {{ auth.user?.role }}）</span>
      </p>
    </header>

    <div class="grid gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-3">
      <div
        v-for="c in cards"
        :key="c.label"
        class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-5"
      >
        <dt class="text-sm font-medium text-slate-500">{{ c.label }}</dt>
        <dd class="mt-2 text-2xl font-bold text-brand-700 sm:text-3xl">{{ c.value }}</dd>
        <p class="mt-1 text-xs text-slate-400">{{ c.hint }}</p>
      </div>
    </div>

    <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-6">
      <h2 class="text-base font-semibold text-slate-800">次のステップ</h2>
      <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-slate-600">
        <li>操作履歴（Activity Logs）コンテキストの実装</li>
        <li>OpenAPI 仕様の記述と型生成</li>
        <li>JWT リフレッシュと 401 インターセプタ強化</li>
        <li>Pest ドメインユニットテスト</li>
      </ul>
    </div>
  </section>
</template>
