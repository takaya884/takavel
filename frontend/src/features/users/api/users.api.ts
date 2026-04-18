import { api } from '@/shared/api/client'
import type { Paginated } from '@/shared/api/pagination'
import type {
  CreateUserRequest,
  Role,
  UpdateUserRequest,
  User,
} from '@/shared/api/schemas'

export type { Role, User, CreateUserRequest, UpdateUserRequest }

export interface UserListParams {
  page?: number
  per_page?: number
  q?: string
  'filter[role]'?: Role
  sort?: string
}

export async function listUsers(params: UserListParams = {}): Promise<Paginated<User>> {
  const { data } = await api.get<Paginated<User>>('/users', { params })
  return data
}

export async function getUser(id: number): Promise<User> {
  const { data } = await api.get<{ data: User }>(`/users/${id}`)
  return data.data
}

export async function createUser(input: CreateUserRequest): Promise<User> {
  const { data } = await api.post<{ data: User }>('/users', input)
  return data.data
}

export async function updateUser(id: number, input: UpdateUserRequest): Promise<User> {
  const { data } = await api.patch<{ data: User }>(`/users/${id}`, input)
  return data.data
}

export async function deleteUser(id: number): Promise<void> {
  await api.delete(`/users/${id}`)
}
