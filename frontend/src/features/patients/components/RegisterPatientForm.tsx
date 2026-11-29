import { zodResolver } from '@hookform/resolvers/zod'
import { useForm, type UseFormRegisterReturn } from 'react-hook-form'
import { Link } from 'react-router'
import { z } from 'zod'
import {
  PatientValidationError,
  type Patient,
  type RegisterPatientField,
} from '../api/patientsApi'
import { useRegisterPatient } from '../hooks/useRegisterPatient'

function todayIso(): string {
  const now = new Date()
  const month = String(now.getMonth() + 1).padStart(2, '0')
  const day = String(now.getDate()).padStart(2, '0')

  return `${now.getFullYear()}-${month}-${day}`
}

const normalizeNam = (nam: string) => nam.replaceAll(' ', '').toUpperCase()

// Mêmes règles que le Domaine, pour répondre sans attendre le serveur.
// Le serveur reste seul juge.
const registerPatientSchema = z.object({
  lastName: z.string().trim().min(1, 'Le nom est obligatoire.'),
  firstName: z.string().trim().min(1, 'Le prénom est obligatoire.'),
  birthDate: z
    .string()
    .min(1, 'La date de naissance est obligatoire.')
    .refine(
      (date) => date <= todayIso(),
      'La date de naissance ne peut pas être dans le futur.',
    ),
  nam: z
    .string()
    .min(1, 'Le NAM est obligatoire.')
    .refine(
      (nam) => /^[A-Z]{4}\d{8}$/.test(normalizeNam(nam)),
      'Le NAM doit contenir 4 lettres suivies de 8 chiffres.',
    ),
})

type RegisterPatientFormValues = z.infer<typeof registerPatientSchema>

type Props = {
  onRegistered: (patient: Patient) => void
}

function inputClassName(hasError: boolean): string {
  const base =
    'mt-1 block w-full rounded-md border bg-white px-3 py-2 text-slate-900 shadow-xs focus:ring-2 focus:outline-none'

  return hasError
    ? `${base} border-red-600 focus:ring-red-600`
    : `${base} border-slate-300 focus:border-teal-600 focus:ring-teal-600`
}

type FieldProps = {
  name: RegisterPatientField
  label: string
  type?: string
  hint?: string
  error?: string
  inputProps: UseFormRegisterReturn
}

function Field({ name, label, type = 'text', hint, error, inputProps }: FieldProps) {
  const describedBy = [hint && `${name}-hint`, error && `${name}-error`]
    .filter(Boolean)
    .join(' ')

  return (
    <div>
      <label htmlFor={name} className="block text-sm font-medium text-slate-700">
        {label}
      </label>
      <input
        id={name}
        type={type}
        autoComplete="off"
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy || undefined}
        className={inputClassName(Boolean(error))}
        {...inputProps}
      />
      {hint && (
        <p id={`${name}-hint`} className="mt-1 text-sm text-slate-500">
          {hint}
        </p>
      )}
      {error && (
        <p id={`${name}-error`} className="mt-1 text-sm text-red-700">
          {error}
        </p>
      )}
    </div>
  )
}

export function RegisterPatientForm({ onRegistered }: Props) {
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors },
  } = useForm<RegisterPatientFormValues>({
    resolver: zodResolver(registerPatientSchema),
    defaultValues: { lastName: '', firstName: '', birthDate: '', nam: '' },
  })

  const registerMutation = useRegisterPatient()

  const onSubmit = handleSubmit((values) => {
    registerMutation.mutate(
      { ...values, nam: normalizeNam(values.nam) },
      {
        onSuccess: (result) => {
          if (result.kind === 'created') {
            onRegistered(result.patient)
          }
        },
        onError: (error) => {
          if (error instanceof PatientValidationError) {
            for (const [field, message] of Object.entries(error.fieldErrors)) {
              setError(field as RegisterPatientField, { message })
            }
          }
        },
      },
    )
  })

  const existingPatient =
    registerMutation.data?.kind === 'alreadyRegistered'
      ? registerMutation.data.existingPatient
      : null

  const unexpectedError =
    registerMutation.error && !(registerMutation.error instanceof PatientValidationError)

  return (
    <form onSubmit={onSubmit} noValidate className="space-y-5">
      <div className="grid gap-5 sm:grid-cols-2">
        <Field
          name="lastName"
          label="Nom"
          error={errors.lastName?.message}
          inputProps={register('lastName')}
        />
        <Field
          name="firstName"
          label="Prénom"
          error={errors.firstName?.message}
          inputProps={register('firstName')}
        />
      </div>
      <Field
        name="birthDate"
        label="Date de naissance"
        type="date"
        error={errors.birthDate?.message}
        inputProps={register('birthDate')}
      />
      <Field
        name="nam"
        label="NAM"
        hint="4 lettres suivies de 8 chiffres, par exemple TREJ 8512 0112."
        error={errors.nam?.message}
        inputProps={register('nam')}
      />

      {existingPatient && (
        <div
          role="alert"
          className="rounded-md bg-amber-50 px-3 py-3 text-sm text-amber-900 ring-1 ring-amber-200"
        >
          <p>
            Un dossier existe déjà pour ce NAM : {existingPatient.lastName},{' '}
            {existingPatient.firstName}, né(e) le {existingPatient.birthDate}.
          </p>
          <Link
            to={`/patients/${existingPatient.id}`}
            className="mt-2 inline-block font-semibold text-amber-950 underline"
          >
            Ouvrir le dossier existant
          </Link>
        </div>
      )}

      {unexpectedError && (
        <p
          role="alert"
          className="rounded-md bg-red-50 px-3 py-2 text-sm text-red-800 ring-1 ring-red-200"
        >
          Une erreur est survenue. Réessayez plus tard.
        </p>
      )}

      <button
        type="submit"
        disabled={registerMutation.isPending}
        className="rounded-md bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 disabled:cursor-not-allowed disabled:opacity-60"
      >
        {registerMutation.isPending ? 'Enregistrement…' : 'Enregistrer le patient'}
      </button>
    </form>
  )
}
