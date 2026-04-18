<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { PlusIcon, PencilSquareIcon, TrashIcon } from '@heroicons/vue/24/outline'
import { listCategories, deleteCategory, type Category } from '../api/categories.api'
import ConfirmDialog from '@/shared/components/ConfirmDialog.vue'

const router = useRouter()
const qc = useQueryClient()

const page = ref(1)
const perPage = ref(20)
const search = ref('')

const { data, isPending, isError } = useQuery({
  queryKey: ['categories', page, perPage, search] as const,
  queryFn: () => listCategories({ page: page.value, per_page: perPage.value, q: search.value || undefined }),
})

const total = computed(() => data.value?.meta.total ?? 0)
const totalPages = computed(() => data.value?.meta.total_pages ?? 1)

const toDelete = ref<Category | null>(null)
const deleteMutation = useMutation({
  mutationFn: (c: Category) => deleteCategory(c.id),
  onSuccess: () => {
    qc.invalidateQueries({ queryKey: ['categories'] })
    toDelete.value = null
  },
})
</script>

<template>
  <section class="space-y-4">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-xl font-bold text-slate-800 sm:text-2xl">カテゴリ管理</h1>
        <p class="text-sm text-slate-500">{{ total }} 件</p>
      </div>
      <div class="flex gap-2">
        <input
          v-model="search"
          type="search"
          placeholder="名前で検索"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm sm:w-64"
        />
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white shadow hover:bg-brand-700"
          @click="router.push('/categories/new')"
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
            <th class="px-4 py-3">名前</th>
            <th class="px-4 py-3">slug</th>
            <th class="px-4 py-3">記事数</th>
            <th class="px-4 py-3 text-right">操作</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-for="c in data.data" :key="c.id" class="hover:bg-slate-50">
            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ c.id }}</td>
            <td class="px-4 py-3 font-medium text-slate-800">{{ c.name }}</td>
            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ c.slug }}</td>
            <td class="px-4 py-3">{{ c.articles_count ?? 0 }}</td>
            <td class="px-4 py-3 text-right">
              <div class="inline-flex items-center gap-1">
                <button class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-700" @click="router.push(`/categories/${c.id}/edit`)">
                  <PencilSquareIcon class="h-4 w-4" />
                </button>
                <button class="rounded-md p-1.5 text-slate-500 hover:bg-red-50 hover:text-red-700" @click="toDelete = c">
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
      title="カテゴリを削除しますか？"
      :message="`「${toDelete?.name ?? ''}」を削除します。紐づく記事はカテゴリ未設定になります。`"
      confirm-label="削除"
      danger
      :loading="deleteMutation.isPending.value"
      @confirm="toDelete && deleteMutation.mutate(toDelete)"
      @close="toDelete = null"
    />
  </section>
</template>
