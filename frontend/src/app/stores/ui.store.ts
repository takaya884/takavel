import { defineStore } from 'pinia'
import { ref } from 'vue'

const KEY_COLLAPSED = 'takavel.sidebarCollapsed'

export const useUiStore = defineStore('ui', () => {
  // デスクトップ: サイドバーの折りたたみ状態
  const sidebarCollapsed = ref<boolean>(localStorage.getItem(KEY_COLLAPSED) === 'true')

  // モバイル: ドロワの開閉状態
  const mobileDrawerOpen = ref(false)

  function toggleSidebarCollapsed() {
    sidebarCollapsed.value = !sidebarCollapsed.value
    localStorage.setItem(KEY_COLLAPSED, String(sidebarCollapsed.value))
  }

  function openMobileDrawer() {
    mobileDrawerOpen.value = true
  }

  function closeMobileDrawer() {
    mobileDrawerOpen.value = false
  }

  return {
    sidebarCollapsed,
    mobileDrawerOpen,
    toggleSidebarCollapsed,
    openMobileDrawer,
    closeMobileDrawer,
  }
})
