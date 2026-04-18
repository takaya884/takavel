import { api } from '@/shared/api/client'
import type { Paginated } from '@/shared/api/pagination'
import type {
  Category,
  CreateCategoryRequest,
  UpdateCategoryRequest,
} from '@/shared/api/schemas'

export type { Category, CreateCategoryRequest, UpdateCategoryRequest }

export interface CategoryListParams {
  page?: number
  per_page?: number
  q?: string
  sort?: string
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

export async function createCategory(input: CreateCategoryRequest): Promise<Category> {
  const { data } = await api.post<{ data: Category }>('/categories', input)
  return data.data
}

export async function updateCategory(id: number, input: UpdateCategoryRequest): Promise<Category> {
  const { data } = await api.patch<{ data: Category }>(`/categories/${id}`, input)
  return data.data
}

export async function deleteCategory(id: number): Promise<void> {
  await api.delete(`/categories/${id}`)
}
