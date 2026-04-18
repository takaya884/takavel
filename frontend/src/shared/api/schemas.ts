/**
 * OpenAPI 生成型から使いやすいエイリアスを re-export する。
 * 生成物 (types.gen.ts) は手動編集しない。再生成: `make openapi-types`
 */
import type { components } from './types.gen'

export type Schemas = components['schemas']

export type Role = Schemas['Role']
export type ArticleStatus = Schemas['ArticleStatus']

export type User = Schemas['User']
export type Category = Schemas['Category']
export type Article = Schemas['Article']
export type ActivityLog = Schemas['ActivityLog']

export type Meta = Schemas['Meta']

export type CreateUserRequest = Schemas['CreateUserRequest']
export type UpdateUserRequest = Schemas['UpdateUserRequest']
export type CreateCategoryRequest = Schemas['CreateCategoryRequest']
export type UpdateCategoryRequest = Schemas['UpdateCategoryRequest']
export type CreateArticleRequest = Schemas['CreateArticleRequest']
export type UpdateArticleRequest = Schemas['UpdateArticleRequest']

export type LoginRequest = Schemas['LoginRequest']
export type LoginResponse = Schemas['LoginResponse']
export type TokenResponse = Schemas['TokenResponse']

export type ProblemDetails = Schemas['ProblemDetails']
