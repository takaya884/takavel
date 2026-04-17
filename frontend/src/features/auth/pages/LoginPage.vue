<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { login } from '../api/auth.api'
import { useAuthStore } from '../stores/auth.store'

const router = useRouter()
const auth = useAuthStore()

const email = ref('admin')
const password = ref('admin')
const loading = ref(false)
const errorMessage = ref<string | null>(null)

async function onSubmit() {
  errorMessage.value = null
  loading.value = true
  try {
    const res = await login({ email: email.value, password: password.value })
    auth.setSession(res.access_token, res.user)
    await router.push('/')
  } catch (e: any) {
    errorMessage.value =
      e?.response?.data?.detail ?? e?.response?.data?.message ?? 'ログインに失敗しました'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="flex min-h-screen items-center justify-center bg-gradient-to-br from-brand-50 to-slate-100 px-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl ring-1 ring-slate-200">
      <div class="mb-6 text-center">
        <h1 class="text-2xl font-bold tracking-tight text-brand-700">takavel</h1>
        <p class="mt-1 text-sm text-slate-500">学習用管理システムにログイン</p>
      </div>

      <form class="space-y-4" @submit.prevent="onSubmit">
        <div>
          <label for="email" class="mb-1 block text-sm font-medium text-slate-700">
            ユーザー名 / メール
          </label>
          <input
            id="email"
            v-model="email"
            type="text"
            autocomplete="username"
            required
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/40"
          />
        </div>

        <div>
          <label for="password" class="mb-1 block text-sm font-medium text-slate-700">
            パスワード
          </label>
          <input
            id="password"
            v-model="password"
            type="password"
            autocomplete="current-password"
            required
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/40"
          />
        </div>

        <p v-if="errorMessage" class="rounded-md bg-red-50 p-2 text-sm text-red-700">
          {{ errorMessage }}
        </p>

        <button
          type="submit"
          :disabled="loading"
          class="w-full rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500/50 disabled:cursor-not-allowed disabled:opacity-60"
        >
          {{ loading ? 'ログイン中...' : 'ログイン' }}
        </button>

        <p class="pt-2 text-center text-xs text-slate-400">
          初期ユーザー: <code class="rounded bg-slate-100 px-1 py-0.5">admin / admin</code>
        </p>
      </form>
    </div>
  </div>
</template>
