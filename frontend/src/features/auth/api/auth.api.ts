import { api } from '@/shared/api/client'
import type { AuthUser } from '../stores/auth.store'

export interface LoginPayload {
  email: string
  password: string
}

export interface LoginResponse {
  user: AuthUser
  access_token: string
  token_type: 'Bearer'
  expires_in: number
}

export async function login(payload: LoginPayload): Promise<LoginResponse> {
  const { data } = await api.post<{ data: LoginResponse }>('/auth/login', payload)
  return data.data
}

export async function fetchMe(): Promise<AuthUser> {
  const { data } = await api.get<{ data: AuthUser }>('/auth/me')
  return data.data
}

export async function logout(): Promise<void> {
  await api.post('/auth/logout')
}
