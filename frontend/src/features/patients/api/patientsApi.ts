import { z } from 'zod'
import { getJson, HttpError, request } from '../../../shared/api/httpClient'

export const patientSchema = z.object({
  id: z.string(),
  lastName: z.string(),
  firstName: z.string(),
  birthDate: z.string(),
})

export type Patient = z.infer<typeof patientSchema>

export type RegisterPatientValues = {
  lastName: string
  firstName: string
  birthDate: string
  nam: string
}

export type RegisterPatientField = keyof RegisterPatientValues

export type RegisterPatientResult =
  | { kind: 'created'; patient: Patient }
  | { kind: 'alreadyRegistered'; existingPatient: Patient }

const createdResponseSchema = z.object({ data: patientSchema })

const conflictResponseSchema = z.object({ existingPatient: patientSchema })

const validationResponseSchema = z.object({
  message: z.string(),
  errors: z.record(z.string(), z.array(z.string())),
})

export class PatientValidationError extends Error {
  readonly fieldErrors: Partial<Record<RegisterPatientField, string>>

  constructor(
    message: string,
    fieldErrors: Partial<Record<RegisterPatientField, string>>,
  ) {
    super(message)
    this.name = 'PatientValidationError'
    this.fieldErrors = fieldErrors
  }
}

const fields: RegisterPatientField[] = ['lastName', 'firstName', 'birthDate', 'nam']

export async function registerPatient(
  values: RegisterPatientValues,
): Promise<RegisterPatientResult> {
  const { status, body } = await request('POST', '/api/patients', values)

  if (status === 201) {
    return { kind: 'created', patient: createdResponseSchema.parse(body).data }
  }

  if (status === 409) {
    return {
      kind: 'alreadyRegistered',
      existingPatient: conflictResponseSchema.parse(body).existingPatient,
    }
  }

  const validation = validationResponseSchema.safeParse(body)
  if (status === 422 && validation.success) {
    const fieldErrors: Partial<Record<RegisterPatientField, string>> = {}
    for (const field of fields) {
      const message = validation.data.errors[field]?.[0]
      if (message) {
        fieldErrors[field] = message
      }
    }

    throw new PatientValidationError(validation.data.message, fieldErrors)
  }

  throw new HttpError(status, body)
}

export type SearchPatientsResult = {
  patients: Patient[]
  exactMatch: boolean
}

const searchResponseSchema = z.object({
  data: z.array(patientSchema),
  meta: z.object({ exactMatch: z.boolean() }),
})

export async function searchPatients(term: string): Promise<SearchPatientsResult> {
  const { status, body } = await getJson(
    `/api/patients?${new URLSearchParams({ q: term })}`,
  )

  if (status !== 200) {
    throw new HttpError(status, body)
  }

  const { data, meta } = searchResponseSchema.parse(body)

  return { patients: data, exactMatch: meta.exactMatch }
}
