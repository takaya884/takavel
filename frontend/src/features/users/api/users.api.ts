import { api } from '@/shared/api/client'
import type { Paginated } from '@/shared/api/pagination'

export type Role = 'admin' | 'editor' | 'viewer'

export interface User {
  id: number
  name: string
  email: string
  role: Role
  email_verified_at: string | null
  created_at: string | null
  updated_at: string | null
}

export interface UserListParams {
  page?: number
  per_page?: number
  q?: string
  'filter[role]'?: Role
  sort?: string
}

export interface CreateUserInput {
  name: string
  email: string
  password: string
  role: Role
}

export type UpdateUserInput = Partial<{
  name: string
  email: string
  password: string
  role: Role
}>

export async function listUsers(params: UserListParams = {}): Promise<Paginated<User>> {
  const { data } = await api.get<Paginated<User>>('/users', { params })
  return data
}

export async function getUser(id: number): Promise<User> {
  const { data } = await api.get<{ data: User }>(`/users/${id}`)
  return data.data
}

export async function createUser(input: CreateUserInput): Promise<User> {
  const { data } = await api.post<{ data: User }>('/users', input)
  return data.data
}

export async function updateUser(id: number, input: UpdateUserInput): Promise<User> {
  const { data } = await api.patch<{ data: User }>(`/users/${id}`, input)
  return data.data
}

export async function deleteUser(id: number): Promise<void> {
  await api.delete(`/users/${id}`)
}
