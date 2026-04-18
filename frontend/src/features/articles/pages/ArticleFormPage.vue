<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { createArticle, getArticle, updateArticle, type ArticleStatus } from '../api/articles.api'
import { listAllCategories } from '@/features/categories/api/categories.api'

const route = useRoute()
const router = useRouter()
const qc = useQueryClient()

const id = computed(() => {
  const v = route.params.id
  return typeof v === 'string' ? Number(v) : null
})
const isEdit = computed(() => id.value !== null)

const title = ref('')
const slug = ref('')
const body = ref('')
const categoryId = ref<number | null>(null)
const status = ref<ArticleStatus>('draft')

const { data: existing } = useQuery({
  queryKey: ['articles', id] as const,
  queryFn: () => getArticle(id.value as number),
  enabled: isEdit,
})

const { data: categories } = useQuery({
  queryKey: ['categories', 'all'] as const,
  queryFn: () => listAllCategories(),
})

watch(existing, (a) => {
  if (a) {
    title.value = a.title
    slug.value = a.slug
    body.value = a.body
    categoryId.value = a.category_id
    status.value = a.status
  }
}, { immediate: true })

const errors = ref<Record<string, string[]>>({})
const serverError = ref<string | null>(null)

const mutation = useMutation({
  mutationFn: async () => {
    errors.value = {}
    serverError.value = null
    const payload = {
      title: title.value,
      body: body.value,
      slug: slug.value || undefined,
      category_id: categoryId.value,
      status: status.value,
    }
    return isEdit.value
      ? await updateArticle(id.value as number, payload)
      : await createArticle(payload)
  },
  onSuccess: () => {
    qc.invalidateQueries({ queryKey: ['articles'] })
    router.push('/articles')
  },
  onError: (e: any) => {
    if (e?.response?.data?.errors) errors.value = e.response.data.errors
    serverError.value = e?.response?.data?.detail ?? e?.response?.data?.message ?? 'エラー'
  },
})
</script>

<template>
  <section class="mx-auto max-w-3xl space-y-4">
    <h1 class="text-xl font-bold text-slate-800 sm:text-2xl">
      {{ isEdit ? '記事編集' : '新規記事' }}
    </h1>

    <form
      class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6"
      @submit.prevent="mutation.mutate()"
    >
      <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">タイトル</label>
        <input v-model="title" type="text" required maxlength="200" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        <p v-if="errors.title" class="mt-1 text-xs text-red-600">{{ errors.title[0] }}</p>
      </div>

      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label class="mb-1 block text-sm font-medium text-slate-700">slug（空で自動生成）</label>
          <input v-model="slug" type="text" pattern="[a-z0-9\-]+" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm" />
          <p v-if="errors.slug" class="mt-1 text-xs text-red-600">{{ errors.slug[0] }}</p>
        </div>
        <div>
          <label class="mb-1 block text-sm font-medium text-slate-700">status</label>
          <select v-model="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="draft">draft</option>
            <option value="published">published</option>
            <option value="archived">archived</option>
          </select>
        </div>
      </div>

      <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">カテゴリ</label>
        <select v-model="categoryId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
          <option :value="null">（未設定）</option>
          <option v-for="c in categories ?? []" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
        <p v-if="errors.category_id" class="mt-1 text-xs text-red-600">{{ errors.category_id[0] }}</p>
      </div>

      <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">本文（Markdown）</label>
        <textarea v-model="body" rows="12" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm" />
        <p v-if="errors.body" class="mt-1 text-xs text-red-600">{{ errors.body[0] }}</p>
      </div>

      <p v-if="serverError" class="rounded-md bg-red-50 p-2 text-sm text-red-700">{{ serverError }}</p>

      <div class="flex justify-end gap-2 pt-2">
        <button type="button" class="rounded-lg px-4 py-2 text-sm text-slate-600 hover:bg-slate-100" @click="router.push('/articles')">キャンセル</button>
        <button type="submit" :disabled="mutation.isPending.value"
          class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-brand-700 disabled:opacity-60">
          {{ mutation.isPending.value ? '保存中...' : '保存' }}
        </button>
      </div>
    </form>
  </section>
</template>
