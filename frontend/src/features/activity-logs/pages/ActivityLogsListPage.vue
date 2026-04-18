<script setup lang="ts">
import { ref, computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { listActivityLogs } from '../api/activity-logs.api'

const page = ref(1)
const perPage = ref(20)
const action = ref('')
const subjectType = ref('')

const { data, isPending, isError } = useQuery({
  queryKey: ['activity-logs', page, perPage, action, subjectType] as const,
  queryFn: () => listActivityLogs({
    page: page.value,
    per_page: perPage.value,
    ...(action.value ? { 'filter[action]': action.value } : {}),
    ...(subjectType.value ? { 'filter[subject_type]': subjectType.value } : {}),
  }),
})

const total = computed(() => data.value?.meta.total ?? 0)
const totalPages = computed(() => data.value?.meta.total_pages ?? 1)

function actionColor(a: string) {
  if (a.endsWith('.created')) return 'bg-emerald-100 text-emerald-700'
  if (a.endsWith('.updated')) return 'bg-sky-100 text-sky-700'
  if (a.endsWith('.deleted')) return 'bg-rose-100 text-rose-700'
  if (a.startsWith('auth.')) return 'bg-violet-100 text-violet-700'
  return 'bg-slate-100 text-slate-700'
}
</script>

<template>
  <section class="space-y-4">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-xl font-bold text-slate-800 sm:text-2xl">操作履歴</h1>
        <p class="text-sm text-slate-500">{{ total }} 件</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <input v-model="action" type="search" placeholder="action (例: users.created)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        <select v-model="subjectType" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
          <option value="">全対象</option>
          <option value="User">User</option>
          <option value="Category">Category</option>
          <option value="Article">Article</option>
        </select>
      </div>
    </header>

    <div v-if="isPending" class="rounded-2xl bg-white p-6 text-sm text-slate-500 shadow-sm ring-1 ring-slate-200">読込中...</div>
    <div v-else-if="isError" class="rounded-2xl bg-red-50 p-4 text-sm text-red-700">読込失敗</div>

    <div v-else class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
          <tr>
            <th class="px-4 py-3">日時</th>
            <th class="px-4 py-3">actor</th>
            <th class="px-4 py-3">action</th>
            <th class="px-4 py-3">対象</th>
            <th class="px-4 py-3">context</th>
            <th class="px-4 py-3">IP</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-for="l in data.data" :key="l.id" class="hover:bg-slate-50">
            <td class="px-4 py-3 font-mono text-xs text-slate-500 whitespace-nowrap">
              {{ l.created_at ? new Date(l.created_at).toLocaleString() : '—' }}
            </td>
            <td class="px-4 py-3 font-mono text-xs text-slate-500">user#{{ l.user_id ?? '—' }}</td>
            <td class="px-4 py-3">
              <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold" :class="actionColor(l.action)">
                {{ l.action }}
              </span>
            </td>
            <td class="px-4 py-3 text-xs text-slate-600">
              {{ l.subject_type ? `${l.subject_type}#${l.subject_id}` : '—' }}
            </td>
            <td class="px-4 py-3">
              <details v-if="Object.keys(l.context).length" class="text-xs">
                <summary class="cursor-pointer text-slate-500">詳細</summary>
                <pre class="mt-1 max-w-xs overflow-x-auto rounded bg-slate-50 p-2 text-[11px]">{{ JSON.stringify(l.context, null, 2) }}</pre>
              </details>
              <span v-else class="text-xs text-slate-400">—</span>
            </td>
            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ l.ip ?? '—' }}</td>
          </tr>
          <tr v-if="!data.data.length">
            <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-400">ログなし</td>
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
  </section>
</template>
