import { defineStore } from 'pinia'
import { ref } from 'vue'

const KEY = 'takavel.sidebarOpen'

export const useUiStore = defineStore('ui', () => {
  const sidebarOpen = ref<boolean>(localStorage.getItem(KEY) !== 'false')

  function toggleSidebar() {
    sidebarOpen.value = !sidebarOpen.value
    localStorage.setItem(KEY, String(sidebarOpen.value))
  }

  return { sidebarOpen, toggleSidebar }
})
