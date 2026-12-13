import { z } from 'zod'
import {
  ensureCsrfCookie,
  getJson,
  HttpError,
  request,
} from '../../../shared/api/httpClient'

export const abilitySchema = z.enum([
  'register-patient',
  'search-patients',
  'perform-triage',
  'view-queue',
  'take-charge-of-patient',
  'view-patient-record',
  'view-triage-history',
  'view-lab-results',
  'manage-accounts',
  'view-audit-log',
])

export type Ability = z.infer<typeof abilitySchema>

export const userSchema = z.object({
  id: z.number(),
  name: z.string(),
  email: z.string(),
  role: z.enum(['nurse', 'doctor', 'admin']),
  roleLabel: z.string(),
  abilities: z.array(abilitySchema),
})

export type User = z.infer<typeof userSchema>

const userResponseSchema = z.object({ data: userSchema })

const errorResponseSchema = z.object({
  message: z.string(),
  errors: z.record(z.string(), z.array(z.string())).optional(),
})

export type Credentials = {
  email: string
  password: string
}

export class LoginError extends Error {
  constructor(message: string) {
    super(message)
    this.name = 'LoginError'
  }
}

export async function login(credentials: Credentials): Promise<User> {
  await ensureCsrfCookie()

  const { status, body } = await request('POST', '/api/login', credentials)

  if (status === 200) {
    return userResponseSchema.parse(body).data
  }

  const error = errorResponseSchema.safeParse(body)
  if ((status === 422 || status === 429) && error.success) {
    throw new LoginError(error.data.errors?.email?.[0] ?? error.data.message)
  }

  throw new HttpError(status, body)
}

export async function fetchCurrentUser(): Promise<User | null> {
  const { status, body } = await getJson('/api/user')

  if (status === 401) {
    return null
  }

  if (status !== 200) {
    throw new HttpError(status, body)
  }

  return userResponseSchema.parse(body).data
}

export async function logout(): Promise<void> {
  const { status, body } = await request('POST', '/api/logout')

  if (status !== 204 && status !== 401) {
    throw new HttpError(status, body)
  }
}

export type SetPasswordValues = {
  token: string
  email: string
  password: string
  password_confirmation: string
}

export class SetPasswordError extends Error {
  readonly field: 'password' | 'link'

  constructor(message: string, field: 'password' | 'link') {
    super(message)
    this.name = 'SetPasswordError'
    this.field = field
  }
}

export async function setPassword(values: SetPasswordValues): Promise<void> {
  await ensureCsrfCookie()

  const { status, body } = await request('POST', '/api/password/set', values)

  if (status === 204) {
    return
  }

  const error = errorResponseSchema.safeParse(body)
  if (status === 422 && error.success) {
    const passwordError = error.data.errors?.password?.[0]
    if (passwordError) {
      throw new SetPasswordError(passwordError, 'password')
    }

    throw new SetPasswordError('Ce lien est invalide ou a expiré.', 'link')
  }

  if (status === 429) {
    throw new SetPasswordError('Trop de tentatives. Réessayez dans une minute.', 'link')
  }

  throw new HttpError(status, body)
}
