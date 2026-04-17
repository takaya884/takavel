import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

export interface AuthUser {
  id: number
  name: string
  email: string
  role: 'admin' | 'editor' | 'viewer'
}

const TOKEN_KEY = 'takavel.accessToken'

export const useAuthStore = defineStore('auth', () => {
  const accessToken = ref<string | null>(localStorage.getItem(TOKEN_KEY))
  const user = ref<AuthUser | null>(null)

  const isAuthenticated = computed(() => !!accessToken.value)
  const role = computed(() => user.value?.role ?? null)

  function setSession(token: string, me: AuthUser) {
    accessToken.value = token
    user.value = me
    localStorage.setItem(TOKEN_KEY, token)
  }

  function clear() {
    accessToken.value = null
    user.value = null
    localStorage.removeItem(TOKEN_KEY)
  }

  return { accessToken, user, role, isAuthenticated, setSession, clear }
})
