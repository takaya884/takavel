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

const props = defineProps<{
  collapsed?: boolean
}>()

const emit = defineEmits<{ (e: 'navigate'): void }>()

const auth = useAuthStore()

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
  <nav class="p-2" aria-label="メインナビゲーション">
    <ul class="space-y-1">
      <li v-for="item in items.filter((i) => i.show)" :key="item.to">
        <router-link
          :to="item.to"
          class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-brand-50 hover:text-brand-700"
          :class="{ 'justify-center': props.collapsed }"
          :title="props.collapsed ? item.label : undefined"
          active-class="bg-brand-50 text-brand-700 font-semibold"
          @click="emit('navigate')"
        >
          <component :is="item.icon" class="h-5 w-5 shrink-0" />
          <span v-if="!props.collapsed" class="truncate">{{ item.label }}</span>
        </router-link>
      </li>
    </ul>
  </nav>
</template>
