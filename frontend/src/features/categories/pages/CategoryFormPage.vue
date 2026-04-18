<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { createCategory, getCategory, updateCategory } from '../api/categories.api'

const route = useRoute()
const router = useRouter()
const qc = useQueryClient()

const id = computed(() => {
  const v = route.params.id
  return typeof v === 'string' ? Number(v) : null
})
const isEdit = computed(() => id.value !== null)

const name = ref('')
const slug = ref('')
const description = ref('')

const { data: existing } = useQuery({
  queryKey: ['categories', id] as const,
  queryFn: () => getCategory(id.value as number),
  enabled: isEdit,
})

watch(existing, (c) => {
  if (c) {
    name.value = c.name
    slug.value = c.slug
    description.value = c.description ?? ''
  }
}, { immediate: true })

const errors = ref<Record<string, string[]>>({})
const serverError = ref<string | null>(null)

const mutation = useMutation({
  mutationFn: async () => {
    errors.value = {}
    serverError.value = null
    const payload = {
      name: name.value,
      slug: slug.value || undefined,
      description: description.value || null,
    }
    return isEdit.value
      ? await updateCategory(id.value as number, payload)
      : await createCategory(payload)
  },
  onSuccess: () => {
    qc.invalidateQueries({ queryKey: ['categories'] })
    router.push('/categories')
  },
  onError: (e: any) => {
    if (e?.response?.data?.errors) errors.value = e.response.data.errors
    serverError.value = e?.response?.data?.detail ?? e?.response?.data?.message ?? 'エラー'
  },
})
</script>

<template>
  <section class="mx-auto max-w-xl space-y-4">
    <h1 class="text-xl font-bold text-slate-800 sm:text-2xl">
      {{ isEdit ? 'カテゴリ編集' : '新規カテゴリ' }}
    </h1>

    <form
      class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6"
      @submit.prevent="mutation.mutate()"
    >
      <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">名前</label>
        <input v-model="name" type="text" required maxlength="100" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        <p v-if="errors.name" class="mt-1 text-xs text-red-600">{{ errors.name[0] }}</p>
      </div>
      <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">slug（空の場合は自動生成）</label>
        <input v-model="slug" type="text" pattern="[a-z0-9\-]+" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm" />
        <p v-if="errors.slug" class="mt-1 text-xs text-red-600">{{ errors.slug[0] }}</p>
      </div>
      <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">説明</label>
        <textarea v-model="description" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        <p v-if="errors.description" class="mt-1 text-xs text-red-600">{{ errors.description[0] }}</p>
      </div>

      <p v-if="serverError" class="rounded-md bg-red-50 p-2 text-sm text-red-700">{{ serverError }}</p>

      <div class="flex justify-end gap-2 pt-2">
        <button type="button" class="rounded-lg px-4 py-2 text-sm text-slate-600 hover:bg-slate-100" @click="router.push('/categories')">キャンセル</button>
        <button type="submit" :disabled="mutation.isPending.value"
          class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-brand-700 disabled:opacity-60">
          {{ mutation.isPending.value ? '保存中...' : '保存' }}
        </button>
      </div>
    </form>
  </section>
</template>
