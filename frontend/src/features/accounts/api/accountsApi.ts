import { z } from 'zod'
import { getJson, HttpError, request } from '../../../shared/api/httpClient'

export const roleSchema = z.enum(['nurse', 'doctor', 'admin'])

export type Role = z.infer<typeof roleSchema>

export const roleLabels: Record<Role, string> = {
  nurse: 'Infirmière',
  doctor: 'Médecin',
  admin: 'Administrateur',
}

export const accountSchema = z.object({
  id: z.number(),
  name: z.string(),
  email: z.string(),
  role: roleSchema,
  roleLabel: z.string(),
  isActive: z.boolean(),
})

export type Account = z.infer<typeof accountSchema>

export type CreateAccountValues = {
  name: string
  email: string
  role: Role
}

export type CreateAccountField = keyof CreateAccountValues

const validationResponseSchema = z.object({
  message: z.string(),
  errors: z.record(z.string(), z.array(z.string())).optional(),
})

export class AccountValidationError extends Error {
  readonly fieldErrors: Partial<Record<CreateAccountField, string>>

  constructor(message: string, fieldErrors: Partial<Record<CreateAccountField, string>>) {
    super(message)
    this.name = 'AccountValidationError'
    this.fieldErrors = fieldErrors
  }
}

/** Refus métier, par exemple désactiver le dernier administrateur actif. */
export class AccountActionError extends Error {
  constructor(message: string) {
    super(message)
    this.name = 'AccountActionError'
  }
}

export async function fetchAccounts(): Promise<Account[]> {
  const { status, body } = await getJson('/api/accounts')

  if (status !== 200) {
    throw new HttpError(status, body)
  }

  return z.object({ data: z.array(accountSchema) }).parse(body).data
}

const fields: CreateAccountField[] = ['name', 'email', 'role']

export async function createAccount(values: CreateAccountValues): Promise<Account> {
  const { status, body } = await request('POST', '/api/accounts', values)

  if (status === 201) {
    return z.object({ data: accountSchema }).parse(body).data
  }

  const validation = validationResponseSchema.safeParse(body)
  if (status === 422 && validation.success) {
    const fieldErrors: Partial<Record<CreateAccountField, string>> = {}
    for (const field of fields) {
      const message = validation.data.errors?.[field]?.[0]
      if (message) {
        fieldErrors[field] = message
      }
    }

    throw new AccountValidationError(validation.data.message, fieldErrors)
  }

  throw new HttpError(status, body)
}

export async function deactivateAccount(id: number): Promise<void> {
  const { status, body } = await request('PATCH', `/api/accounts/${id}/deactivate`)

  if (status === 204) {
    return
  }

  const refusal = validationResponseSchema.safeParse(body)
  if (status === 422 && refusal.success) {
    throw new AccountActionError(refusal.data.message)
  }

  throw new HttpError(status, body)
}
