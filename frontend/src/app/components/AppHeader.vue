<script setup lang="ts">
import { Bars3Icon, ArrowRightOnRectangleIcon } from '@heroicons/vue/24/outline'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/features/auth/stores/auth.store'
import { useUiStore } from '../stores/ui.store'
import { logout as logoutApi } from '@/features/auth/api/auth.api'

const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()

async function handleLogout() {
  try {
    await logoutApi()
  } catch {
    // noop
  }
  auth.clear()
  await router.push('/login')
}
</script>

<template>
  <header class="sticky top-0 z-20 flex h-14 items-center justify-between border-b border-slate-200 bg-white px-4 shadow-sm">
    <div class="flex items-center gap-3">
      <button
        type="button"
        class="rounded-md p-1.5 text-slate-600 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/40"
        :aria-expanded="ui.sidebarOpen"
        aria-controls="app-sidebar"
        @click="ui.toggleSidebar()"
      >
        <Bars3Icon class="h-5 w-5" />
      </button>
      <span class="text-lg font-bold tracking-tight text-brand-700">takavel</span>
    </div>

    <div class="flex items-center gap-3">
      <div class="hidden text-right text-xs leading-tight sm:block">
        <div class="font-semibold text-slate-700">{{ auth.user?.name }}</div>
        <div class="text-slate-400">{{ auth.user?.role }}</div>
      </div>
      <button
        type="button"
        class="inline-flex items-center gap-1 rounded-md px-3 py-1.5 text-sm text-slate-600 hover:bg-slate-100"
        @click="handleLogout"
      >
        <ArrowRightOnRectangleIcon class="h-4 w-4" />
        ログアウト
      </button>
    </div>
  </header>
</template>
