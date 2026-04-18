import { api } from '@/shared/api/client'
import type { Paginated } from '@/shared/api/pagination'

export interface Category {
  id: number
  name: string
  slug: string
  description: string | null
  articles_count: number | null
  created_at: string | null
  updated_at: string | null
}

export interface CategoryListParams {
  page?: number
  per_page?: number
  q?: string
  sort?: string
}

export interface CategoryInput {
  name: string
  slug?: string
  description?: string | null
}

export async function listCategories(params: CategoryListParams = {}): Promise<Paginated<Category>> {
  const { data } = await api.get<Paginated<Category>>('/categories', { params })
  return data
}

export async function listAllCategories(): Promise<Category[]> {
  const res = await listCategories({ per_page: 100 })
  return res.data
}

export async function getCategory(id: number): Promise<Category> {
  const { data } = await api.get<{ data: Category }>(`/categories/${id}`)
  return data.data
}

export async function createCategory(input: CategoryInput): Promise<Category> {
  const { data } = await api.post<{ data: Category }>('/categories', input)
  return data.data
}

export async function updateCategory(id: number, input: Partial<CategoryInput>): Promise<Category> {
  const { data } = await api.patch<{ data: Category }>(`/categories/${id}`, input)
  return data.data
}

export async function deleteCategory(id: number): Promise<void> {
  await api.delete(`/categories/${id}`)
}
