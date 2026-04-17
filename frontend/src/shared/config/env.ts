import { z } from 'zod'

const schema = z.object({
  VITE_API_BASE_URL: z.string().url(),
  VITE_APP_NAME: z.string().default('takavel'),
})

const parsed = schema.safeParse(import.meta.env)

if (!parsed.success) {
  console.error('❌ 環境変数の検証に失敗:', parsed.error.flatten().fieldErrors)
  throw new Error('Invalid env configuration')
}

export const env = parsed.data
