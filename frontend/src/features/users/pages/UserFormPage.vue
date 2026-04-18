<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import {
  createUser,
  getUser,
  updateUser,
  type CreateUserRequest,
  type Role,
  type UpdateUserRequest,
} from '../api/users.api'

const route = useRoute()
const router = useRouter()
const qc = useQueryClient()

const id = computed(() => {
  const v = route.params.id
  return typeof v === 'string' ? Number(v) : null
})
const isEdit = computed(() => id.value !== null)

const name = ref('')
const email = ref('')
const password = ref('')
const role = ref<Role>('viewer')

const { data: existing } = useQuery({
  queryKey: ['users', id] as const,
  queryFn: () => getUser(id.value as number),
  enabled: isEdit,
})

watch(existing, (u) => {
  if (u) {
    name.value = u.name
    email.value = u.email
    role.value = u.role
  }
}, { immediate: true })

const errors = ref<Record<string, string[]>>({})
const serverError = ref<string | null>(null)

const mutation = useMutation({
  mutationFn: async () => {
    errors.value = {}
    serverError.value = null
    if (isEdit.value) {
      const payload: UpdateUserRequest = {
        name: name.value,
        email: email.value,
        role: role.value,
      }
      if (password.value) payload.password = password.value
      return await updateUser(id.value as number, payload)
    } else {
      const payload: CreateUserRequest = {
        name: name.value,
        email: email.value,
        password: password.value,
        role: role.value,
      }
      return await createUser(payload)
    }
  },
  onSuccess: () => {
    qc.invalidateQueries({ queryKey: ['users'] })
    router.push('/users')
  },
  onError: (e: any) => {
    if (e?.response?.data?.errors) errors.value = e.response.data.errors
    serverError.value = e?.response?.data?.detail ?? e?.response?.data?.message ?? 'エラーが発生しました'
  },
})
</script>

<template>
  <section class="mx-auto max-w-xl space-y-4">
    <header>
      <h1 class="text-xl font-bold text-slate-800 sm:text-2xl">
        {{ isEdit ? 'ユーザー編集' : '新規ユーザー作成' }}
      </h1>
    </header>

    <form
      class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6"
      @submit.prevent="mutation.mutate()"
    >
      <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">名前</label>
        <input v-model="name" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        <p v-if="errors.name" class="mt-1 text-xs text-red-600">{{ errors.name[0] }}</p>
      </div>

      <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">メール / ID</label>
        <input v-model="email" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        <p v-if="errors.email" class="mt-1 text-xs text-red-600">{{ errors.email[0] }}</p>
      </div>

      <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">
          パスワード{{ isEdit ? '（変更する場合のみ入力）' : '' }}
        </label>
        <input
          v-model="password"
          type="password"
          :required="!isEdit"
          autocomplete="new-password"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
        />
        <p v-if="errors.password" class="mt-1 text-xs text-red-600">{{ errors.password[0] }}</p>
      </div>

      <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">ロール</label>
        <select v-model="role" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
          <option value="admin">admin</option>
          <option value="editor">editor</option>
          <option value="viewer">viewer</option>
        </select>
        <p v-if="errors.role" class="mt-1 text-xs text-red-600">{{ errors.role[0] }}</p>
      </div>

      <p v-if="serverError" class="rounded-md bg-red-50 p-2 text-sm text-red-700">{{ serverError }}</p>

      <div class="flex justify-end gap-2 pt-2">
        <button
          type="button"
          class="rounded-lg px-4 py-2 text-sm text-slate-600 hover:bg-slate-100"
          @click="router.push('/users')"
        >キャンセル</button>
        <button
          type="submit"
          :disabled="mutation.isPending.value"
          class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-brand-700 disabled:opacity-60"
        >
          {{ mutation.isPending.value ? '保存中...' : '保存' }}
        </button>
      </div>
    </form>
  </section>
</template>
