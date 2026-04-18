import { api } from '@/shared/api/client'
import type { Paginated } from '@/shared/api/pagination'
import type {
  Article,
  ArticleStatus,
  CreateArticleRequest,
  UpdateArticleRequest,
} from '@/shared/api/schemas'

export type { Article, ArticleStatus, CreateArticleRequest, UpdateArticleRequest }

export interface ArticleListParams {
  page?: number
  per_page?: number
  q?: string
  'filter[status]'?: ArticleStatus
  'filter[category_id]'?: number
  'filter[author_id]'?: number
  sort?: string
}

export async function listArticles(params: ArticleListParams = {}): Promise<Paginated<Article>> {
  const { data } = await api.get<Paginated<Article>>('/articles', { params })
  return data
}

export async function getArticle(id: number): Promise<Article> {
  const { data } = await api.get<{ data: Article }>(`/articles/${id}`)
  return data.data
}

export async function createArticle(input: CreateArticleRequest): Promise<Article> {
  const { data } = await api.post<{ data: Article }>('/articles', input)
  return data.data
}

export async function updateArticle(id: number, input: UpdateArticleRequest): Promise<Article> {
  const { data } = await api.patch<{ data: Article }>(`/articles/${id}`, input)
  return data.data
}

export async function deleteArticle(id: number): Promise<void> {
  await api.delete(`/articles/${id}`)
}
