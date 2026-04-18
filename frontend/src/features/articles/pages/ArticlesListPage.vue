<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { PlusIcon, PencilSquareIcon, TrashIcon } from '@heroicons/vue/24/outline'
import { listArticles, deleteArticle, type Article, type ArticleStatus } from '../api/articles.api'
import { useAuthStore } from '@/features/auth/stores/auth.store'
import ConfirmDialog from '@/shared/components/ConfirmDialog.vue'

const router = useRouter()
const qc = useQueryClient()
const auth = useAuthStore()

const page = ref(1)
const perPage = ref(20)
const search = ref('')
const status = ref<ArticleStatus | ''>('')

const canCreate = computed(() => auth.role === 'admin' || auth.role === 'editor')

const { data, isPending, isError } = useQuery({
  queryKey: ['articles', page, perPage, search, status] as const,
  queryFn: () => listArticles({
    page: page.value,
    per_page: perPage.value,
    q: search.value || undefined,
    ...(status.value ? { 'filter[status]': status.value as ArticleStatus } : {}),
  }),
})

const total = computed(() => data.value?.meta.total ?? 0)
const totalPages = computed(() => data.value?.meta.total_pages ?? 1)

const toDelete = ref<Article | null>(null)
const deleteMutation = useMutation({
  mutationFn: (a: Article) => deleteArticle(a.id),
  onSuccess: () => {
    qc.invalidateQueries({ queryKey: ['articles'] })
    toDelete.value = null
  },
})

function statusStyle(s: ArticleStatus) {
  return {
    'bg-emerald-100 text-emerald-700': s === 'published',
    'bg-slate-100 text-slate-600': s === 'draft',
    'bg-amber-100 text-amber-700': s === 'archived',
  }
}
</script>

<template>
  <section class="space-y-4">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-xl font-bold text-slate-800 sm:text-2xl">記事管理</h1>
        <p class="text-sm text-slate-500">{{ total }} 件</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <input v-model="search" type="search" placeholder="タイトル・本文" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        <select v-model="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
          <option value="">全status</option>
          <option value="draft">draft</option>
          <option value="published">published</option>
          <option value="archived">archived</option>
        </select>
        <button
          v-if="canCreate"
          type="button"
          class="inline-flex items-center gap-1 rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white shadow hover:bg-brand-700"
          @click="router.push('/articles/new')"
        >
          <PlusIcon class="h-4 w-4" /> 新規
        </button>
      </div>
    </header>

    <div v-if="isPending" class="rounded-2xl bg-white p-6 text-sm text-slate-500 shadow-sm ring-1 ring-slate-200">読込中...</div>
    <div v-else-if="isError" class="rounded-2xl bg-red-50 p-4 text-sm text-red-700">読込失敗</div>

    <div v-else class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
          <tr>
            <th class="px-4 py-3">ID</th>
            <th class="px-4 py-3">タイトル</th>
            <th class="px-4 py-3">status</th>
            <th class="px-4 py-3">公開日時</th>
            <th class="px-4 py-3 text-right">操作</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-for="a in data.data" :key="a.id" class="hover:bg-slate-50">
            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ a.id }}</td>
            <td class="px-4 py-3 font-medium text-slate-800">{{ a.title }}</td>
            <td class="px-4 py-3">
              <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold" :class="statusStyle(a.status)">
                {{ a.status }}
              </span>
            </td>
            <td class="px-4 py-3 text-xs text-slate-500">{{ a.published_at ? new Date(a.published_at).toLocaleString() : '—' }}</td>
            <td class="px-4 py-3 text-right">
              <div class="inline-flex items-center gap-1">
                <button class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-700" @click="router.push(`/articles/${a.id}/edit`)">
                  <PencilSquareIcon class="h-4 w-4" />
                </button>
                <button class="rounded-md p-1.5 text-slate-500 hover:bg-red-50 hover:text-red-700" @click="toDelete = a">
                  <TrashIcon class="h-4 w-4" />
                </button>
              </div>
            </td>
          </tr>
          <tr v-if="!data.data.length">
            <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-400">データなし</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="totalPages > 1" class="flex items-center justify-between text-sm text-slate-600">
      <span>{{ page }} / {{ totalPages }}</span>
      <div class="flex gap-2">
        <button class="rounded-md border border-slate-300 px-3 py-1.5 disabled:opacity-50" :disabled="page <= 1" @click="page--">前へ</button>
        <button class="rounded-md border border-slate-300 px-3 py-1.5 disabled:opacity-50" :disabled="page >= totalPages" @click="page++">次へ</button>
      </div>
    </div>

    <ConfirmDialog
      :open="!!toDelete"
      title="記事を削除しますか？"
      :message="`「${toDelete?.title ?? ''}」を削除します。`"
      confirm-label="削除"
      danger
      :loading="deleteMutation.isPending.value"
      @confirm="toDelete && deleteMutation.mutate(toDelete)"
      @close="toDelete = null"
    />
  </section>
</template>
