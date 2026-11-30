import { z } from 'zod'
import { getJson, HttpError } from '../../../shared/api/httpClient'

export const waitingPatientSchema = z.object({
  triageId: z.string(),
  patient: z.object({
    id: z.string(),
    lastName: z.string(),
    firstName: z.string(),
    age: z.number(),
  }),
  priority: z.number().int().min(1).max(5),
  priorityLabel: z.string(),
  targetMinutes: z.number(),
  validatedAt: z.string(),
  waitingMinutes: z.number(),
})

export type WaitingPatient = z.infer<typeof waitingPatientSchema>

export async function fetchWaitingQueue(): Promise<WaitingPatient[]> {
  const { status, body } = await getJson('/api/queue')

  if (status !== 200) {
    throw new HttpError(status, body)
  }

  return z.object({ data: z.array(waitingPatientSchema) }).parse(body).data
}
