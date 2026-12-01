import { z } from 'zod'
import { getJson, HttpError, request } from '../../../shared/api/httpClient'

const queuedPatientSchema = z.object({
  id: z.string(),
  lastName: z.string(),
  firstName: z.string(),
  age: z.number(),
})

export const waitingPatientSchema = z.object({
  triageId: z.string(),
  patient: queuedPatientSchema,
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

export const myPatientSchema = z.object({
  triageId: z.string(),
  patient: queuedPatientSchema,
  priority: z.number().int().min(1).max(5),
  priorityLabel: z.string(),
  takenInChargeAt: z.string(),
})

export type MyPatient = z.infer<typeof myPatientSchema>

export async function fetchMyPatients(): Promise<MyPatient[]> {
  const { status, body } = await getJson('/api/my-patients')

  if (status !== 200) {
    throw new HttpError(status, body)
  }

  return z.object({ data: z.array(myPatientSchema) }).parse(body).data
}

/** Un collègue a pris ce patient en charge juste avant. */
export class AlreadyTakenInChargeError extends Error {
  constructor(message: string) {
    super(message)
    this.name = 'AlreadyTakenInChargeError'
  }
}

export async function takeCharge(triageId: string): Promise<void> {
  const { status, body } = await request(
    'POST',
    `/api/triages/${encodeURIComponent(triageId)}/take-charge`,
  )

  if (status === 200) {
    return
  }

  if (status === 409) {
    throw new AlreadyTakenInChargeError(
      z.object({ message: z.string() }).parse(body).message,
    )
  }

  throw new HttpError(status, body)
}
