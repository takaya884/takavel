<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { PlusIcon, PencilSquareIcon, TrashIcon } from '@heroicons/vue/24/outline'
import { listUsers, deleteUser, type User } from '../api/users.api'
import ConfirmDialog from '@/shared/components/ConfirmDialog.vue'

const router = useRouter()
const qc = useQueryClient()

const page = ref(1)
const perPage = ref(20)
const search = ref('')

const { data, isPending, isError, error } = useQuery({
  queryKey: ['users', page, perPage, search] as const,
  queryFn: () => listUsers({ page: page.value, per_page: perPage.value, q: search.value || undefined }),
})

const total = computed(() => data.value?.meta.total ?? 0)
const totalPages = computed(() => data.value?.meta.total_pages ?? 1)

const toDelete = ref<User | null>(null)

const deleteMutation = useMutation({
  mutationFn: (u: User) => deleteUser(u.id),
  onSuccess: () => {
    qc.invalidateQueries({ queryKey: ['users'] })
    toDelete.value = null
  },
})
</script>

<template>
  <section class="space-y-4">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-xl font-bold text-slate-800 sm:text-2xl">ユーザー管理</h1>
        <p class="text-sm text-slate-500">{{ total }} 件</p>
      </div>
      <div class="flex gap-2">
        <input
          v-model="search"
          type="search"
          placeholder="名前・メールで検索"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm sm:w-64"
        />
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white shadow hover:bg-brand-700"
          @click="router.push('/users/new')"
        >
          <PlusIcon class="h-4 w-4" /> 新規
        </button>
      </div>
    </header>

    <div v-if="isPending" class="rounded-2xl bg-white p-6 text-sm text-slate-500 shadow-sm ring-1 ring-slate-200">
      読込中...
    </div>
    <div v-else-if="isError" class="rounded-2xl bg-red-50 p-4 text-sm text-red-700">
      読込失敗: {{ (error as Error)?.message }}
    </div>

    <div v-else class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
          <tr>
            <th class="px-4 py-3">ID</th>
            <th class="px-4 py-3">名前</th>
            <th class="px-4 py-3">メール</th>
            <th class="px-4 py-3">ロール</th>
            <th class="px-4 py-3 text-right">操作</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-for="u in data.data" :key="u.id" class="hover:bg-slate-50">
            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ u.id }}</td>
            <td class="px-4 py-3 font-medium text-slate-800">{{ u.name }}</td>
            <td class="px-4 py-3 text-slate-600">{{ u.email }}</td>
            <td class="px-4 py-3">
              <span
                class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold"
                :class="{
                  'bg-rose-100 text-rose-700': u.role === 'admin',
                  'bg-amber-100 text-amber-700': u.role === 'editor',
                  'bg-sky-100 text-sky-700': u.role === 'viewer',
                }"
              >
                {{ u.role }}
              </span>
            </td>
            <td class="px-4 py-3 text-right">
              <div class="inline-flex items-center gap-1">
                <button
                  type="button"
                  class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-700"
                  @click="router.push(`/users/${u.id}/edit`)"
                >
                  <PencilSquareIcon class="h-4 w-4" />
                </button>
                <button
                  type="button"
                  class="rounded-md p-1.5 text-slate-500 hover:bg-red-50 hover:text-red-700"
                  @click="toDelete = u"
                >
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
        <button
          class="rounded-md border border-slate-300 px-3 py-1.5 disabled:opacity-50"
          :disabled="page <= 1"
          @click="page--"
        >前へ</button>
        <button
          class="rounded-md border border-slate-300 px-3 py-1.5 disabled:opacity-50"
          :disabled="page >= totalPages"
          @click="page++"
        >次へ</button>
      </div>
    </div>

    <ConfirmDialog
      :open="!!toDelete"
      title="ユーザーを削除しますか？"
      :message="`「${toDelete?.name ?? ''}」を削除します。この操作は取り消せません。`"
      confirm-label="削除"
      danger
      :loading="deleteMutation.isPending.value"
      @confirm="toDelete && deleteMutation.mutate(toDelete)"
      @close="toDelete = null"
    />
  </section>
</template>
