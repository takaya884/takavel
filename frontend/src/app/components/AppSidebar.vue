<script setup lang="ts">
import { computed } from 'vue'
import {
  HomeIcon,
  DocumentTextIcon,
  TagIcon,
  ClipboardDocumentListIcon,
  UsersIcon,
  UserCircleIcon,
} from '@heroicons/vue/24/outline'
import { useAuthStore } from '@/features/auth/stores/auth.store'
import { useUiStore } from '../stores/ui.store'

const auth = useAuthStore()
const ui = useUiStore()

interface NavItem {
  to: string
  label: string
  icon: typeof HomeIcon
  show: boolean
}

const items = computed<NavItem[]>(() => [
  { to: '/', label: 'ダッシュボード', icon: HomeIcon, show: true },
  { to: '/articles', label: '記事管理', icon: DocumentTextIcon, show: true },
  { to: '/categories', label: 'カテゴリ管理', icon: TagIcon, show: auth.role === 'admin' },
  {
    to: '/activity-logs',
    label: '操作履歴',
    icon: ClipboardDocumentListIcon,
    show: auth.role === 'admin' || auth.role === 'editor',
  },
  { to: '/users', label: 'ユーザー管理', icon: UsersIcon, show: auth.role === 'admin' },
  { to: '/profile', label: 'プロフィール', icon: UserCircleIcon, show: true },
])
</script>

<template>
  <aside
    id="app-sidebar"
    class="sticky top-14 h-[calc(100vh-3.5rem)] shrink-0 overflow-y-auto border-r border-slate-200 bg-white transition-all duration-200"
    :class="ui.sidebarOpen ? 'w-64' : 'w-16'"
  >
    <nav class="p-2">
      <ul class="space-y-1">
        <li v-for="item in items.filter((i) => i.show)" :key="item.to">
          <router-link
            :to="item.to"
            class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-brand-50 hover:text-brand-700"
            active-class="bg-brand-50 text-brand-700 font-semibold"
          >
            <component :is="item.icon" class="h-5 w-5 shrink-0" />
            <span v-if="ui.sidebarOpen" class="truncate">{{ item.label }}</span>
          </router-link>
        </li>
      </ul>
    </nav>
  </aside>
</template>
