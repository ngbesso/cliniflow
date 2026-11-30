import { z } from 'zod'
import { HttpError, request } from '../../../shared/api/httpClient'

export const symptomOptions = [
  { value: 'chest-pain', label: 'Douleur thoracique' },
  { value: 'respiratory-distress', label: 'Détresse respiratoire' },
  { value: 'stroke-signs', label: 'Signes d’AVC (visage, bras, parole)' },
  { value: 'severe-bleeding', label: 'Hémorragie abondante' },
  { value: 'open-fracture', label: 'Fracture ouverte' },
  { value: 'poisoning', label: 'Intoxication ou ingestion d’un produit' },
] as const

export const consciousnessOptions = [
  { value: 'alert', label: 'Alerte' },
  { value: 'voice', label: 'Réagit à la voix' },
  { value: 'pain', label: 'Réagit à la douleur' },
  { value: 'unresponsive', label: 'Ne réagit pas' },
] as const

export type Symptom = (typeof symptomOptions)[number]['value']
export type Consciousness = (typeof consciousnessOptions)[number]['value']

const vitalsSchema = z.object({
  spo2: z.number(),
  heartRate: z.number(),
  respiratoryRate: z.number(),
  systolicBloodPressure: z.number(),
  temperature: z.number(),
  pain: z.number(),
  consciousness: z.enum(['alert', 'voice', 'pain', 'unresponsive']),
})

const symptomsSchema = z.array(
  z.enum([
    'chest-pain',
    'respiratory-distress',
    'stroke-signs',
    'severe-bleeding',
    'open-fracture',
    'poisoning',
  ]),
)

export const measurementSchema = z.object({
  priority: z.number().int().min(1).max(5),
  priorityLabel: z.string(),
  reasons: z.array(z.string()),
  vitals: vitalsSchema,
  symptoms: symptomsSchema,
  measuredBy: z.number(),
  measuredAt: z.string(),
})

export type Measurement = z.infer<typeof measurementSchema>

export const triageSchema = measurementSchema.extend({
  id: z.string(),
  patientId: z.string(),
  nurseId: z.number(),
  targetMinutes: z.number(),
  history: z.array(measurementSchema),
  status: z.enum(['in_progress', 'validated']),
  recordedAt: z.string(),
  validatedBy: z.number().nullable(),
  validatedAt: z.string().nullable(),
})

export type Triage = z.infer<typeof triageSchema>

export type RecordTriageValues = {
  spo2: number
  heartRate: number
  respiratoryRate: number
  systolicBloodPressure: number
  temperature: number
  pain: number
  consciousness: Consciousness
  symptoms: Symptom[]
}

export type TriageField = keyof RecordTriageValues

export type RecordTriageResult =
  | { kind: 'created'; triage: Triage }
  | { kind: 'alreadyInProgress'; existingTriage: Triage }

const validationResponseSchema = z.object({
  message: z.string(),
  errors: z.record(z.string(), z.array(z.string())).optional(),
})

export class TriageValidationError extends Error {
  readonly fieldErrors: Partial<Record<TriageField, string>>

  constructor(message: string, fieldErrors: Partial<Record<TriageField, string>>) {
    super(message)
    this.name = 'TriageValidationError'
    this.fieldErrors = fieldErrors
  }
}

const fields: TriageField[] = [
  'spo2',
  'heartRate',
  'respiratoryRate',
  'systolicBloodPressure',
  'temperature',
  'pain',
  'consciousness',
  'symptoms',
]

export async function recordTriage(
  patientId: string,
  values: RecordTriageValues,
): Promise<RecordTriageResult> {
  const { status, body } = await request(
    'POST',
    `/api/patients/${encodeURIComponent(patientId)}/triages`,
    values,
  )

  if (status === 201) {
    return { kind: 'created', triage: z.object({ data: triageSchema }).parse(body).data }
  }

  if (status === 409) {
    return {
      kind: 'alreadyInProgress',
      existingTriage: z.object({ existingTriage: triageSchema }).parse(body)
        .existingTriage,
    }
  }

  const validation = validationResponseSchema.safeParse(body)
  if (status === 422 && validation.success) {
    const fieldErrors: Partial<Record<TriageField, string>> = {}
    for (const field of fields) {
      const message = validation.data.errors?.[field]?.[0]
      if (message) {
        fieldErrors[field] = message
      }
    }

    throw new TriageValidationError(validation.data.message, fieldErrors)
  }

  throw new HttpError(status, body)
}

/** Le triage est validé : il ne peut plus être modifié. */
export class TriageLockedError extends Error {
  constructor(message: string) {
    super(message)
    this.name = 'TriageLockedError'
  }
}

export async function reviseTriage(
  triageId: string,
  values: RecordTriageValues,
): Promise<Triage> {
  const { status, body } = await request(
    'PUT',
    `/api/triages/${encodeURIComponent(triageId)}`,
    values,
  )

  if (status === 200) {
    return z.object({ data: triageSchema }).parse(body).data
  }

  const validation = validationResponseSchema.safeParse(body)
  if (status === 422 && validation.success) {
    if (!validation.data.errors) {
      throw new TriageLockedError(validation.data.message)
    }

    const fieldErrors: Partial<Record<TriageField, string>> = {}
    for (const field of fields) {
      const message = validation.data.errors[field]?.[0]
      if (message) {
        fieldErrors[field] = message
      }
    }

    throw new TriageValidationError(validation.data.message, fieldErrors)
  }

  throw new HttpError(status, body)
}

export async function validateTriage(triageId: string): Promise<Triage> {
  const { status, body } = await request(
    'POST',
    `/api/triages/${encodeURIComponent(triageId)}/validate`,
  )

  if (status === 200) {
    return z.object({ data: triageSchema }).parse(body).data
  }

  const refusal = validationResponseSchema.safeParse(body)
  if (status === 422 && refusal.success) {
    throw new TriageLockedError(refusal.data.message)
  }

  throw new HttpError(status, body)
}
