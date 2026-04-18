import { api } from '@/shared/api/client'
import type { Paginated } from '@/shared/api/pagination'
import type { ActivityLog } from '@/shared/api/schemas'

export type { ActivityLog }

export interface ActivityLogListParams {
  page?: number
  per_page?: number
  'filter[user_id]'?: number
  'filter[action]'?: string
  'filter[subject_type]'?: string
  'filter[from]'?: string
  'filter[to]'?: string
  sort?: string
}

export async function listActivityLogs(params: ActivityLogListParams = {}): Promise<Paginated<ActivityLog>> {
  const { data } = await api.get<Paginated<ActivityLog>>('/activity-logs', { params })
  return data
}

export async function getActivityLog(id: number): Promise<ActivityLog> {
  const { data } = await api.get<{ data: ActivityLog }>(`/activity-logs/${id}`)
  return data.data
}
