import { z } from 'zod'
import { getJson, HttpError } from '../../../shared/api/httpClient'

const triageHistorySchema = z.object({
  data: z.array(
    z.object({
      triageId: z.string(),
      recordedAt: z.string(),
      priority: z.number().int().min(1).max(5),
      priorityLabel: z.string(),
      nurseName: z.string(),
    }),
  ),
  meta: z.object({
    patient: z.object({ id: z.string(), lastName: z.string(), firstName: z.string() }),
    page: z.number(),
    lastPage: z.number(),
    perPage: z.number(),
    total: z.number(),
  }),
})

export type TriageHistory = z.infer<typeof triageHistorySchema>

/** Renvoie null si le patient ou le triage de référence n'existe pas. */
export async function fetchTriageHistory(
  patientId: string,
  before: string | null,
  page: number,
): Promise<TriageHistory | null> {
  const query = new URLSearchParams({ page: String(page) })
  if (before) {
    query.set('before', before)
  }

  const { status, body } = await getJson(
    `/api/patients/${encodeURIComponent(patientId)}/triages?${query}`,
  )

  if (status === 404) {
    return null
  }

  if (status !== 200) {
    throw new HttpError(status, body)
  }

  return triageHistorySchema.parse(body)
}
