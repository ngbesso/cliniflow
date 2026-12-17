import { z } from 'zod'
import { getJson, HttpError } from '../../../shared/api/httpClient'

const pendingLabResultSchema = z.object({
  id: z.string(),
  externalId: z.string(),
  maskedNam: z.string(),
  code: z.string(),
  label: z.string(),
  value: z.number(),
  unit: z.string(),
  referenceLow: z.number().nullable(),
  referenceHigh: z.number().nullable(),
  observedAt: z.string(),
  receivedAt: z.string(),
})

export type PendingLabResult = z.infer<typeof pendingLabResultSchema>

export type PendingLabResults = { results: PendingLabResult[]; total: number }

export async function fetchPendingLabResults(): Promise<PendingLabResults> {
  const { status, body } = await getJson('/api/lab-results/pending')

  if (status !== 200) {
    throw new HttpError(status, body)
  }

  const parsed = z
    .object({
      data: z.array(pendingLabResultSchema),
      meta: z.object({ total: z.number() }),
    })
    .parse(body)

  return { results: parsed.data, total: parsed.meta.total }
}
