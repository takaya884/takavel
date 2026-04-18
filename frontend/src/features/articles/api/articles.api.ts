import { api } from '@/shared/api/client'
import type { Paginated } from '@/shared/api/pagination'

export type ArticleStatus = 'draft' | 'published' | 'archived'

export interface Article {
  id: number
  author_id: number
  category_id: number | null
  title: string
  slug: string
  body: string
  status: ArticleStatus
  published_at: string | null
  created_at: string | null
  updated_at: string | null
}

export interface ArticleListParams {
  page?: number
  per_page?: number
  q?: string
  'filter[status]'?: ArticleStatus
  'filter[category_id]'?: number
  'filter[author_id]'?: number
  sort?: string
}

export interface ArticleInput {
  title: string
  body: string
  category_id?: number | null
  slug?: string
  status?: ArticleStatus
}

export async function listArticles(params: ArticleListParams = {}): Promise<Paginated<Article>> {
  const { data } = await api.get<Paginated<Article>>('/articles', { params })
  return data
}

export async function getArticle(id: number): Promise<Article> {
  const { data } = await api.get<{ data: Article }>(`/articles/${id}`)
  return data.data
}

export async function createArticle(input: ArticleInput): Promise<Article> {
  const { data } = await api.post<{ data: Article }>('/articles', input)
  return data.data
}

export async function updateArticle(id: number, input: Partial<ArticleInput>): Promise<Article> {
  const { data } = await api.patch<{ data: Article }>(`/articles/${id}`, input)
  return data.data
}

export async function deleteArticle(id: number): Promise<void> {
  await api.delete(`/articles/${id}`)
}
