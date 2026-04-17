import axios, { type AxiosInstance } from 'axios'
import { env } from '../config/env'
import { useAuthStore } from '@/features/auth/stores/auth.store'

export const api: AxiosInstance = axios.create({
  baseURL: env.VITE_API_BASE_URL,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
  timeout: 10000,
})

api.interceptors.request.use((config) => {
  const auth = useAuthStore()
  if (auth.accessToken) {
    config.headers.Authorization = `Bearer ${auth.accessToken}`
  }
  return config
})

api.interceptors.response.use(
  (res) => res,
  (error) => {
    if (error.response?.status === 401) {
      const auth = useAuthStore()
      auth.clear()
    }
    return Promise.reject(error)
  },
)
