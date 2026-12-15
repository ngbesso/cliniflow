import { z } from 'zod'
import { getJson, HttpError, request } from '../../../shared/api/httpClient'

const currentTriageSchema = z.object({
  id: z.string(),
  status: z.enum(['in_progress', 'validated', 'taken_in_charge']),
  priority: z.number().int().min(1).max(5),
  priorityLabel: z.string(),
  reasons: z.array(z.string()),
  vitals: z.object({
    spo2: z.number(),
    heartRate: z.number(),
    respiratoryRate: z.number(),
    systolicBloodPressure: z.number(),
    temperature: z.number(),
    pain: z.number(),
    consciousness: z.enum(['alert', 'voice', 'pain', 'unresponsive']),
  }),
  symptoms: z.array(z.string()),
  recordedAt: z.string(),
  nurseName: z.string(),
  validatedAt: z.string().nullable(),
  takenInChargeAt: z.string().nullable(),
  doctorName: z.string().nullable(),
})

const patientRecordSchema = z.object({
  data: z.object({
    id: z.string(),
    lastName: z.string(),
    firstName: z.string(),
    birthDate: z.string(),
    age: z.number(),
    maskedNam: z.string(),
    currentTriage: currentTriageSchema.nullable(),
    pastTriages: z.object({
      data: z.array(
        z.object({
          triageId: z.string(),
          recordedAt: z.string(),
          priority: z.number().int().min(1).max(5),
          priorityLabel: z.string(),
          nurseName: z.string(),
        }),
      ),
      total: z.number(),
    }),
    labResults: z.object({
      data: z.array(
        z.object({
          id: z.string(),
          observedAt: z.string(),
          code: z.string(),
          label: z.string(),
          value: z.number(),
          unit: z.string(),
          referenceLow: z.number().nullable(),
          referenceHigh: z.number().nullable(),
        }),
      ),
      total: z.number(),
    }),
  }),
})

export type PatientRecord = z.infer<typeof patientRecordSchema>['data']
export type CurrentTriage = z.infer<typeof currentTriageSchema>
export type LabResult = PatientRecord['labResults']['data'][number]

function recordUrl(patientId: string): string {
  return `/api/patients/${encodeURIComponent(patientId)}`
}

/** Renvoie null si le patient n'existe pas. */
export async function fetchPatientRecord(
  patientId: string,
): Promise<PatientRecord | null> {
  const { status, body } = await getJson(recordUrl(patientId))

  if (status === 404) {
    return null
  }

  if (status !== 200) {
    throw new HttpError(status, body)
  }

  return patientRecordSchema.parse(body).data
}

/** NAM en clair. Chaque appel est journalisé côté serveur. */
export async function revealNam(patientId: string): Promise<string> {
  const { status, body } = await request('POST', `${recordUrl(patientId)}/nam/reveal`)

  if (status !== 200) {
    throw new HttpError(status, body)
  }

  return z.object({ data: z.object({ nam: z.string() }) }).parse(body).data.nam
}
